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
