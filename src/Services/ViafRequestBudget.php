<?php
namespace Yarm\Yarm\Services;

use Carbon\CarbonImmutable;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;

class ViafRequestBudget
{
    private ?ViafDeferred $deferred = null;
    public function __construct(private LockedJsonState $store) {}
    public function clearDeferral(): void { $this->deferred = null; }
    public function deferral(): ?ViafDeferred { return $this->deferred; }
    public function beginLookup(): ?ViafDeferred
    {
        $this->clearDeferral();
        if (!config('yarm-viaf.enabled')) return null;
        try {
            $status = $this->status();
            if ($status['retry_at']) $this->deferred = new ViafDeferred($status['retry_at'], $status['reason']);
        } catch (\Throwable $error) {
            $this->deferred = new ViafDeferred($this->now()->addMinutes(5)->timestamp, 'VIAF ledger unavailable: '.$error->getMessage());
        }
        return $this->deferred;
    }
    private function now(): CarbonImmutable { return CarbonImmutable::now('UTC'); }

    public function status(): array
    {
        return $this->store->update(config('yarm-viaf.ledger'), function (&$state) {
            return $this->limits($state) + ['ledger'=>config('yarm-viaf.ledger')];
        });
    }

    private function limits(array &$state): array
    {
        $now = $this->now();
        $attempts = array_values(array_filter($state['attempts'] ?? [], fn($at)=>$at > $now->subDays(30)->timestamp));
        $state['attempts'] = $attempts;
        $daily = count(array_filter($attempts, fn($at)=>$at >= $now->startOfDay()->timestamp));
        $until = (int) ($state['pause_until'] ?? 0);
        if ($daily >= max(1, min(800, (int) config('yarm-viaf.daily_budget', 800)))) $until = max($until, $now->addDay()->startOfDay()->timestamp);
        if (count($attempts) >= max(1, min(9000, (int) config('yarm-viaf.rolling_30_day_budget', 9000)))) $until = max($until, min($attempts)+30*86400);
        return ['daily_attempts'=>$daily, 'rolling_attempts'=>count($attempts), 'retry_at'=>$until > $now->timestamp ? $until : null,
            'reason'=>$state['pause_reason'] ?? 'Shared VIAF request budget reached.'];
    }

    private function reserve(): ?ViafDeferred
    {
        try {
            return $this->store->update(config('yarm-viaf.ledger'), function (&$state) {
                $status = $this->limits($state);
                if ($status['retry_at']) return new ViafDeferred($status['retry_at'], $status['reason']);
                // Reserve BEFORE sending; failed/timeout attempts count too.
                $state['attempts'][] = $this->now()->timestamp;
                return null;
            });
        } catch (\Throwable $error) {
            // Fail closed: broken state must not silently disable the fleet limit.
            return new ViafDeferred($this->now()->addMinutes(5)->timestamp, 'VIAF ledger unavailable: '.$error->getMessage());
        }
    }

    private function retryAt($response, int $fallback): int
    {
        $now = $this->now()->timestamp;
        $waits = [];
        $retry = trim($response->getHeaderLine('Retry-After'));
        if ($retry !== '') $waits[] = ctype_digit($retry) ? $now+(int)$retry : (strtotime($retry) ?: 0);
        $reset = trim($response->getHeaderLine('ratelimit-reset'));
        if (ctype_digit($reset)) $waits[] = (int)$reset > $now ? (int)$reset : $now+(int)$reset;
        return max($now+1, ...($waits ?: [$now+$fallback]));
    }

    private function observe($response): void
    {
        $status = $response->getStatusCode();
        $remaining = $response->getHeaderLine('x-ratelimit-remaining-day') ?: $response->getHeaderLine('ratelimit-remaining');
        $month = $response->getHeaderLine('x-ratelimit-remaining-month');
        $reserve = max(0, (int) config('yarm-viaf.provider_reserve', 200));
        $low = ctype_digit($remaining) && (int)$remaining <= $reserve;
        $lowMonth = ctype_digit($month) && (int)$month <= $reserve;
        if (!in_array($status, [429,403], true) && !$low && !$lowMonth) return;
        $until = $this->retryAt($response, $status === 403 ? 3600 : ($lowMonth ? 30*86400 : 86400));
        if ($lowMonth) {
            // A generic reset often describes only the DAILY window.
            $monthReset = trim($response->getHeaderLine('x-ratelimit-reset-month'));
            $until = max($until, ctype_digit($monthReset)
                ? ((int)$monthReset > $this->now()->timestamp ? (int)$monthReset : $this->now()->timestamp+(int)$monthReset)
                : $this->now()->addDays(30)->timestamp);
        }
        $reason = 'VIAF '.($status === 429 ? 'HTTP 429' : ($status === 403 ? 'HTTP 403' : 'provider quota reserve reached'));
        try {
            $this->store->update(config('yarm-viaf.ledger'), function (&$state) use ($until, $reason) {
                $state['pause_until'] = max((int) ($state['pause_until'] ?? 0), $until);
                $state['pause_reason'] = $reason;
            });
        } catch (\Throwable $error) {
            $this->deferred = new ViafDeferred($until, 'Cannot persist VIAF pause: '.$error->getMessage());
            return;
        }
        if (in_array($status, [429,403], true)) $this->deferred = new ViafDeferred($until, $reason);
    }

    public function middleware(): callable
    {
        return function ($handler) {
            return function ($request, $options) use ($handler) {
                $host = strtolower($request->getUri()->getHost());
                if (!in_array($host, ['viaf.org','www.viaf.org'], true)) return $handler($request, $options);
                if (!config('yarm-viaf.lookups_enabled', true)) {
                    return Create::promiseFor(new Response(403, ['Content-Type'=>'application/json','X-YARM-VIAF-Disabled'=>'1'],
                        json_encode(['message'=>'VIAF lookups disabled by installation settings.'])));
                }
                if (!config('yarm-viaf.enabled')) return $handler($request, $options);
                if ($blocked = $this->reserve()) {
                    $this->deferred = $blocked;
                    return Create::promiseFor(new Response(429, ['Content-Type'=>'application/json',
                        'Retry-After'=>(string)max(1,$blocked->retryAt-$this->now()->timestamp), 'X-YARM-VIAF-Deferred'=>'1'],
                        json_encode(['message'=>$blocked->getMessage()])));
                }
                return $handler($request, $options)->then(function ($response) {
                    $this->observe($response);
                    return $response;
                });
            };
        };
    }
}
