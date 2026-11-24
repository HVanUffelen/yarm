<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\GndRequestThrottle;
use Yarm\Yarm\Services\LockedJsonState;

class GndRequestThrottleTest extends TestCase
{
    private string $path;
    protected function setUp(): void {parent::setUp();$this->path=sys_get_temp_dir().'/gnd-throttle-'.bin2hex(random_bytes(8));config(['yarm-gnd.ledger'=>$this->path,'yarm-gnd.requests_per_minute'=>2]);}
    protected function tearDown(): void {foreach (glob($this->path.'*') as $file) unlink($file);parent::tearDown();}
    private function worker(): GndRequestThrottle
    {
        return new class(new LockedJsonState()) extends GndRequestThrottle {
            public int $clock=1000;
            protected function now(): int {return $this->clock;}
        };
    }
    public function test_independent_workers_share_window_and_inflight_reservations(): void
    {
        $a=$this->worker();$b=$this->worker();
        $this->assertNull($a->reserve('one'));
        $this->assertSame(1030,$b->reserve('one'));
        $this->assertNull($b->reserve('two'));
        $this->assertSame(1060,$a->reserve('three'));
        $a->clock=1060;$this->assertNull($a->reserve('three'));
    }
    public function test_retry_after_is_hostwide_and_transport_backoff_is_per_record(): void
    {
        $a=$this->worker();$b=$this->worker();
        $this->assertSame(1120,$a->observe('one',429,['retry-after'=>'120']));
        $this->assertSame(1120,$b->reserve('different'));
        $a->clock=$b->clock=1120;$this->assertNull($b->reserve('different'));
        $this->assertSame(1150,$a->observe('failed',0));
        $a->clock=1150;$this->assertSame(1210,$a->observe('failed',500));
        $this->assertSame(1210,$a->reserve('failed'));
        $a->clock=1210;$this->assertNull($a->observe('failed',200));
        $this->assertNull($a->reserve('failed'));
    }
    public function test_http_date_corruption_and_other_ledger_isolation(): void
    {
        $a=$this->worker();$date=gmdate('D, d M Y H:i:s',1300).' GMT';
        $this->assertSame(1300,$a->observe('one',503,['retry-after'=>$date]));
        $viaf=$this->path.'.viaf';file_put_contents($viaf,'unchanged');
        file_put_contents($this->path,'broken JSON');
        $this->assertSame(1060,$a->reserve('two'));
        $this->assertSame('broken JSON',file_get_contents($this->path));
        $this->assertSame('unchanged',file_get_contents($viaf));
    }
}
