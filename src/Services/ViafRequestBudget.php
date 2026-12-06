<?php
namespace Yarm\Yarm\Services;

use Carbon\CarbonImmutable;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;

class ViafRequestBudget
{
    private ?ViafDeferred $deferred = null;
    private int $backgroundDepth = 0;
    public function __construct(private LockedJsonState $store) {}
    private function updateState(callable $operation): mixed
    {
        $contract = \Yarm\Yarm\Contracts\RequestBudgetStateStore::class;
        return app()->bound($contract)
            ? app($contract)->update('viaf', $operation)
            : $this->store->update(config('yarm-viaf.ledger'), $operation);
    }
    public function clearDeferral(): void { $this->deferred = null; }
    public function deferral(): ?ViafDeferred { return $this->deferred; }
    public function forBackground(callable $operation): mixed
    {
        $this->backgroundDepth++;
        try { return $operation(); }
        finally { $this->backgroundDepth--; }
    }
    public function beginLookup(): ?ViafDeferred
    {
        $this->clearDeferral();
        if (!config('yarm-viaf.enabled')) return null;
        try {
            $status = $this->updateState(
                fn(&$state) => $this->limits($state, $this->backgroundDepth > 0));
            if ($status['retry_at']) $this->deferred = new ViafDeferred($status['retry_at'], $status['reason']);
        } catch (\Throwable $error) {
            $this->deferred = new ViafDeferred($this->now()->addMinutes(5)->timestamp, 'VIAF ledger unavailable: '.$error->getMessage());
        }
        return $this->deferred;
    }
    private function now(): CarbonImmutable { return CarbonImmutable::now('UTC'); }

    public function status(): array
    {
        return $this->updateState(function (&$state) {
            $manual = $this->limits($state);
            $background = $this->limits($state, true);
            return $manual + ['ledger'=>config('yarm-viaf.ledger'),
                'backend'=>app()->bound(\Yarm\Yarm\Contracts\RequestBudgetStateStore::class)?'shared':'json',
                'background_retry_at'=>$background['retry_at'], 'background_reason'=>$background['reason']];
        });
    }

    private function limits(array &$state, bool $background = false): array
    {
        $now = $this->now();
        $attempts = array_values(array_filter($state['attempts'] ?? [], fn($at)=>$at > $now->subDays(30)->timestamp));
        $state['attempts'] = $attempts;
        $daily = count(array_filter($attempts, fn($at)=>$at >= $now->startOfDay()->timestamp));
        $until = (int) ($state['pause_until'] ?? 0);
        $reason = $until > $now->timestamp ? ($state['pause_reason'] ?? 'VIAF provider pause.') : 'Shared VIAF request budget reached.';
        $dailyLimit = max(1, min(800, (int) config('yarm-viaf.daily_budget', 800)));
        $rollingLimit = max(1, min(9000, (int) config('yarm-viaf.rolling_30_day_budget', 9000)));
        if ($daily >= $dailyLimit) {
            if ($until <= $now->timestamp) $reason = 'Shared VIAF daily request budget reached.';
            $until = max($until, $now->addDay()->startOfDay()->timestamp);
        }
        if (count($attempts) >= $rollingLimit) {
            if ($until <= $now->timestamp) $reason = 'Shared VIAF rolling 30-day request budget reached.';
            $until = max($until, min($attempts)+30*86400);
        }
        if ($background) {
            $dailyThreshold = $dailyLimit - max(0, min($dailyLimit, (int) config('yarm-viaf.manual_daily_reserve', 200)));
            $rollingThreshold = $rollingLimit - max(0, min($rollingLimit, (int) config('yarm-viaf.manual_rolling_30_day_reserve', 1000)));
            if ($daily >= $dailyThreshold) {
                if ($until <= $now->timestamp) $reason = 'Background VIAF paused to preserve daily capacity for manual lookups.';
                $until = max($until, $now->addDay()->startOfDay()->timestamp);
            }
            if (count($attempts) >= $rollingThreshold) {
                if ($until <= $now->timestamp) $reason = 'Background VIAF paused to preserve rolling 30-day capacity for manual lookups.';
                $sorted = $attempts;
                sort($sorted, SORT_NUMERIC);
                $resume = $rollingThreshold > 0 ? $sorted[count($sorted)-$rollingThreshold]+30*86400 : $now->addDay()->startOfDay()->timestamp;
                $until = max($until, $resume);
            }
        }
        return ['daily_attempts'=>$daily, 'rolling_attempts'=>count($attempts), 'retry_at'=>$until > $now->timestamp ? $until : null,
            'reason'=>$reason];
    }

    private function reserve(): ?ViafDeferred
    {
        try {
            return $this->updateState(function (&$state) {
                $status = $this->limits($state, $this->backgroundDepth > 0);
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
            $this->updateState(function (&$state) use ($until, $reason) {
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
