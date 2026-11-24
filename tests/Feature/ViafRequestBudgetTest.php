<?php
namespace Yarm\Yarm\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Yarm\Yarm\Services\ViafRequestBudget;

class ViafRequestBudgetTest extends TestCase
{
    private string $path;
    protected function setUp(): void
    {
        parent::setUp();
        $this->path = sys_get_temp_dir().'/yarm-viaf-test-'.bin2hex(random_bytes(8));
        config(['yarm-viaf.enabled'=>true, 'yarm-viaf.ledger'=>$this->path, 'yarm-viaf.daily_budget'=>3,
            'yarm-viaf.rolling_30_day_budget'=>9000, 'yarm-viaf.provider_reserve'=>0]);
        CarbonImmutable::setTestNow('2026-10-28 22:00:00 UTC');
    }
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        foreach (glob($this->path.'*') as $file) unlink($file);
        parent::tearDown();
    }
    public function test_shared_budget_counts_wire_attempts_across_clients_and_resets_at_utc_midnight(): void
    {
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'1'])]);
        for ($i=0; $i<3; $i++) $this->assertSame(200, Http::get('https://viaf.org/viaf/1')->status());
        // A new budget instance sees the same file: a second application cannot reset it.
        $second = new ViafRequestBudget(app(\Yarm\Yarm\Services\LockedJsonState::class));
        $this->assertSame(3, $second->status()['daily_attempts']);
        $this->assertSame(429, Http::get('https://viaf.org/viaf/2')->status());
        Http::assertSentCount(3);
        CarbonImmutable::setTestNow('2026-10-29 00:00:01 UTC');
        $this->assertSame(200, Http::get('https://viaf.org/viaf/2')->status());
        $this->assertSame(1, $second->status()['daily_attempts']);
    }
    public function test_provider_pause_is_shared_and_honors_the_longer_reset(): void
    {
        Http::fake(['viaf.org/*'=>Http::response([], 429, ['Retry-After'=>'120','ratelimit-reset'=>'300'])]);
        $this->assertSame(429, Http::get('https://viaf.org/viaf/1')->status());
        $quota = app(ViafRequestBudget::class)->status();
        $this->assertSame(CarbonImmutable::now()->timestamp+300, $quota['retry_at']);
        $this->assertSame('1', Http::get('https://viaf.org/viaf/2')->header('X-YARM-VIAF-Deferred'));
        Http::assertSentCount(1);
    }
    public function test_monthly_limit_and_successful_responses_with_low_provider_reserve_are_respected(): void
    {
        config(['yarm-viaf.rolling_30_day_budget'=>1]);
        Http::fake(['viaf.org/*'=>Http::sequence()->push(['viafID'=>'1'])
            ->push(['viafID'=>'1'], 200, ['x-ratelimit-remaining-day'=>'199','Retry-After'=>'180'])]);
        Http::get('https://viaf.org/viaf/1');
        CarbonImmutable::setTestNow('2026-10-29 00:00:01 UTC');
        $this->assertSame(429, Http::get('https://viaf.org/viaf/2')->status());
        Http::assertSentCount(1);
        CarbonImmutable::setTestNow('2026-11-29 00:00:01 UTC');
        config(['yarm-viaf.provider_reserve'=>200, 'yarm-viaf.rolling_30_day_budget'=>9000]);
        $this->assertSame(200, Http::get('https://viaf.org/viaf/1')->status());
        $this->assertSame(CarbonImmutable::now()->timestamp+180, app(ViafRequestBudget::class)->status()['retry_at']);
    }
    public function test_network_failures_consume_budget_and_unrelated_hosts_are_untouched(): void
    {
        Http::fake(function ($request) {
            if ($request->url() === 'https://viaf.org/viaf/1') throw new ConnectionException('test');
            return Http::response([]);
        });
        try { Http::get('https://viaf.org/viaf/1'); } catch (ConnectionException) {}
        $this->assertSame(1, app(ViafRequestBudget::class)->status()['daily_attempts']);
        $this->assertSame(200, Http::get('https://www.wikidata.org/')->status());
        $this->assertSame(1, app(ViafRequestBudget::class)->status()['daily_attempts']);
    }
    public function test_corrupt_ledger_fails_closed_without_resetting_evidence(): void
    {
        file_put_contents($this->path, '{broken');
        Http::fake();
        $this->assertSame(429, Http::get('https://viaf.org/viaf/1')->status());
        Http::assertNothingSent();
        $this->assertSame('{broken', file_get_contents($this->path));
    }

    public function test_background_stops_at_daily_reserve_while_manual_can_use_remaining_capacity(): void
    {
        config(['yarm-viaf.manual_daily_reserve'=>1, 'yarm-viaf.manual_rolling_30_day_reserve'=>0]);
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'1'])]);
        $budget = app(ViafRequestBudget::class);
        $statuses = $budget->forBackground(function () {
            return [Http::get('https://viaf.org/viaf/1')->status(),
                Http::get('https://viaf.org/viaf/2')->status(), Http::get('https://viaf.org/viaf/3')->status()];
        });
        $this->assertSame([200,200,429], $statuses);
        $status = $budget->status();
        $this->assertNull($status['retry_at']);
        $this->assertSame(CarbonImmutable::parse('2026-10-29 00:00 UTC')->timestamp, $status['background_retry_at']);
        $this->assertStringContainsString('manual', $status['background_reason']);
        // A second application sees exactly the same shared remaining allowance.
        $other = new ViafRequestBudget(app(\Yarm\Yarm\Services\LockedJsonState::class));
        $this->assertSame(2, $other->status()['daily_attempts']);
        $this->assertSame(200, Http::get('https://viaf.org/viaf/3')->status());
        $this->assertSame(429, Http::get('https://viaf.org/viaf/4')->status());
        Http::assertSentCount(3);
        CarbonImmutable::setTestNow('2026-10-29 00:00:01 UTC');
        $this->assertSame(200, $budget->forBackground(fn()=>Http::get('https://viaf.org/viaf/5')->status()));
    }

    public function test_rolling_reserve_protects_manual_requests_across_utc_days(): void
    {
        config(['yarm-viaf.daily_budget'=>800, 'yarm-viaf.rolling_30_day_budget'=>3,
            'yarm-viaf.manual_daily_reserve'=>0, 'yarm-viaf.manual_rolling_30_day_reserve'=>1]);
        $now = CarbonImmutable::now()->timestamp;
        // Existing timestamp-only ledger remains valid; no migration/reset.
        file_put_contents($this->path, json_encode(['attempts'=>[$now-86400, $now-3600],
            'pause_until'=>$now-10, 'pause_reason'=>'Old VIAF HTTP 403']));
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'1'])]);
        $budget = app(ViafRequestBudget::class);
        $this->assertSame($now-86400+30*86400, $budget->status()['background_retry_at']);
        $this->assertStringContainsString('rolling', $budget->status()['background_reason']);
        $this->assertSame(429, $budget->forBackground(fn()=>Http::get('https://viaf.org/viaf/1')->status()));
        $this->assertSame(200, Http::get('https://viaf.org/viaf/1')->status());
        $this->assertSame(429, Http::get('https://viaf.org/viaf/2')->status());
        Http::assertSentCount(1);
    }

    public function test_background_context_is_restored_after_nested_operations_and_exceptions(): void
    {
        config(['yarm-viaf.manual_daily_reserve'=>3, 'yarm-viaf.manual_rolling_30_day_reserve'=>0]);
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'1'])]);
        $budget = app(ViafRequestBudget::class);
        try {
            $budget->forBackground(function () use ($budget) {
                $this->assertSame(429, $budget->forBackground(fn()=>Http::get('https://viaf.org/viaf/1')->status()));
                throw new \RuntimeException('fixture');
            });
        } catch (\RuntimeException $error) { $this->assertSame('fixture', $error->getMessage()); }
        $this->assertSame(200, Http::get('https://viaf.org/viaf/1')->status());
        Http::assertSentCount(1);
    }

    public function test_provider_pause_still_blocks_manual_and_background_requests(): void
    {
        Http::fake(['viaf.org/*'=>Http::response([], 403)]);
        $budget = app(ViafRequestBudget::class);
        $this->assertSame(403, Http::get('https://viaf.org/viaf/1')->status());
        $this->assertSame(429, Http::get('https://viaf.org/viaf/2')->status());
        $this->assertSame(429, $budget->forBackground(fn()=>Http::get('https://viaf.org/viaf/3')->status()));
        Http::assertSentCount(1);
    }

    public function test_concurrent_background_workers_cannot_spend_the_manual_reserve(): void
    {
        if (!function_exists('pcntl_fork')) $this->markTestSkipped('Requires pcntl.');
        config(['yarm-viaf.manual_daily_reserve'=>1, 'yarm-viaf.manual_rolling_30_day_reserve'=>0]);
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'1'])]);
        $children = [];
        for ($worker=0; $worker<4; $worker++) {
            $pid = pcntl_fork();
            if ($pid === -1) $this->fail('Cannot fork reserve test worker.');
            if ($pid === 0) {
                $allowed = app(ViafRequestBudget::class)->forBackground(function () {
                    $count = 0;
                    for ($i=0; $i<3; $i++) $count += Http::get('https://viaf.org/viaf/1')->status() === 200 ? 1 : 0;
                    return $count;
                });
                file_put_contents($this->path.'.worker-'.getmypid(), (string)$allowed);
                exit(0);
            }
            $children[] = $pid;
        }
        $allowed = 0;
        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
            $this->assertSame(0, pcntl_wexitstatus($status));
            $allowed += (int) file_get_contents($this->path.'.worker-'.$pid);
        }
        $this->assertSame(2, $allowed);
        $this->assertSame(200, Http::get('https://viaf.org/viaf/1')->status());
        $this->assertSame(3, app(ViafRequestBudget::class)->status()['daily_attempts']);
    }

    public function test_concurrent_workers_cannot_each_spend_the_full_budget(): void
    {
        if (!function_exists('pcntl_fork')) $this->markTestSkipped('Requires pcntl for concurrent-worker coverage.');
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'1'])]);
        $children = [];
        for ($worker=0; $worker<4; $worker++) {
            $pid = pcntl_fork();
            if ($pid === -1) $this->fail('Cannot fork quota test worker.');
            if ($pid === 0) {
                $allowed = 0;
                for ($request=0; $request<3; $request++) $allowed += Http::get('https://viaf.org/viaf/1')->status() === 200 ? 1 : 0;
                file_put_contents($this->path.'.worker-'.getmypid(), (string)$allowed);
                exit(0);
            }
            $children[] = $pid;
        }
        $allowed = 0;
        foreach ($children as $pid) {
            pcntl_waitpid($pid,$status);
            $this->assertSame(0,pcntl_wexitstatus($status));
            $allowed += (int)file_get_contents($this->path.'.worker-'.$pid);
        }
        $this->assertSame(3,$allowed);
        $this->assertSame(3,app(ViafRequestBudget::class)->status()['daily_attempts']);
    }
}
