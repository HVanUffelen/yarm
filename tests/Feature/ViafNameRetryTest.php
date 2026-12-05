<?php
namespace Yarm\Yarm\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Services\ViafDeferred;
use Yarm\Yarm\Services\ViafNameRetryService;
use Yarm\Yarm\Services\ViafRequestBudget;
use Yarm\Yarm\Services\NameAuthorityEnrichmentService;

class ViafNameRetryTest extends TestCase
{
    private string $path;
    private string $previous;
    protected function setUp(): void
    {
        parent::setUp();
        config(['yarm-viaf.lookups_enabled' => true]);
        app(\Yarm\Yarm\Services\NameAuthorityIdentifierRegistry::class)
            ->register('GND_id', 'DNB', 'DNB|');
        $this->path = sys_get_temp_dir().'/yarm-viaf-retry-'.bin2hex(random_bytes(8));
        config(['yarm-viaf.enabled'=>true, 'yarm-viaf.ledger'=>$this->path.'.quota', 'yarm-viaf.backlog'=>$this->path.'.backlog',
            'yarm-viaf.daily_budget'=>800, 'yarm-viaf.provider_reserve'=>0]);
        $this->previous = DB::getDefaultConnection();
        config(['database.connections.viaf_retry'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('viaf_retry');
        DB::getSchemaBuilder()->create('names', function ($table) {
            $table->id(); $table->string('name'); $table->string('first_name')->nullable();
            foreach (['VIAF_id','GND_id','ISNI_id','ORCID_id','WIKIDATA_id','checked','auto_success','information'] as $field) $table->text($field)->nullable();
            $table->timestamps();
        });
        DB::table('names')->insert(['id'=>1,'name'=>'Example','GND_id'=>'123456','checked'=>'yes','information'=>'Reviewed']);
    }
    protected function tearDown(): void
    {
        foreach (glob($this->path.'*') as $file) unlink($file);
        DB::setDefaultConnection($this->previous); DB::purge('viaf_retry');
        parent::tearDown();
    }
    public function test_import_lookup_on_429_is_deferred_once_without_marking_name_checked_or_not_found(): void
    {
        Http::fake(['viaf.org/*'=>Http::response([],429,['Retry-After'=>'300']), 'www.wikidata.org/*'=>Http::response(['search'=>[]])]);
        $service = app(NameAuthorityEnrichmentService::class);
        $before = Name::find(1)->getAttributes();
        $this->assertSame('deferred', $service->enrichName(Name::find(1), false)['status']);
        $this->assertSame('deferred', $service->enrichName(Name::find(1), false)['status']);
        $this->assertSame($before, Name::find(1)->getAttributes());
        $this->assertSame(['pending'=>1], app(ViafNameRetryService::class)->status()['counts']);
        $viaf = Http::recorded(fn($request)=>str_contains($request->url(),'viaf.org'));
        $this->assertCount(1, $viaf);
        $this->assertArrayHasKey('paused_until', app(ViafNameRetryService::class)->retry(25));
    }

    public function test_authority_preparation_retains_provider_wait_without_writing_legacy_tasks(): void
    {
        config(['yarm-gnd.enabled'=>false]);
        Http::preventStrayRequests();
        Http::fake(['viaf.org/*'=>Http::response([],429,['Retry-After'=>'300'])]);
        $before=Name::find(1)->getAttributes();
        $result=app(NameAuthorityEnrichmentService::class)->prepareAuthorityTask(Name::find(1));
        $this->assertSame('deferred',$result['status']);$this->assertGreaterThan(time(),$result['retry_at']);
        $this->assertSame($before,Name::find(1)->getAttributes());
        $this->assertFileDoesNotExist($this->path.'.backlog');
    }

    public function test_authority_preparation_uses_gnd_evidence_before_spending_viaf_requests(): void
    {
        config(['yarm-gnd.enabled'=>true]);Http::preventStrayRequests();
        $gnd=\Mockery::mock(\Yarm\Yarm\Services\GndPersonEnrichment::class);
        $gnd->shouldReceive('prepare')->once()->andReturn(['status'=>'prepared','synthetic'=>true]);
        $this->app->instance(\Yarm\Yarm\Services\GndPersonEnrichment::class,$gnd);
        $before=Name::find(1)->getAttributes();
        $result=app(NameAuthorityEnrichmentService::class)->prepareAuthorityTask(Name::find(1));
        $this->assertSame('gnd',$result['provider']);$this->assertTrue($result['prepared']['synthetic']);
        $this->assertSame($before,Name::find(1)->getAttributes());Http::assertNothingSent();
    }
    public function test_explicit_correction_verifies_known_viaf_even_when_gnd_exists(): void
    {
        config(['yarm-gnd.enabled'=>true]);Http::preventStrayRequests();
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777'])]);
        DB::table('names')->where('id',1)->update(['VIAF_id'=>'777']);
        $gnd=\Mockery::mock(\Yarm\Yarm\Services\GndPersonEnrichment::class);$gnd->shouldNotReceive('prepare');
        $this->app->instance(\Yarm\Yarm\Services\GndPersonEnrichment::class,$gnd);
        $result=app(NameAuthorityEnrichmentService::class)->prepareAuthorityTask(Name::find(1),false,true,true);
        $this->assertSame('would_update',$result['status']);$this->assertSame('777',$result['viaf_id']);
        Http::assertSentCount(1);
    }

    public function test_reserved_capacity_pauses_imports_and_retries_without_spending_manual_allowance(): void
    {
        config(['yarm-viaf.daily_budget'=>3, 'yarm-viaf.manual_daily_reserve'=>1,
            'yarm-viaf.manual_rolling_30_day_reserve'=>0]);
        file_put_contents($this->path.'.quota', json_encode(['attempts'=>[time(), time()]]));
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777'])]);
        $before = Name::find(1)->getAttributes();
        $result = app(NameAuthorityEnrichmentService::class)->enrichName(Name::find(1), true);
        $this->assertSame('deferred', $result['status']);
        $retry = app(ViafNameRetryService::class);
        $this->assertSame(['pending'=>1], $retry->status()['counts']);
        $queue = file_get_contents($this->path.'.backlog');
        $paused = $retry->retry(25);
        $this->assertArrayHasKey('paused_until', $paused);
        $this->assertStringContainsString('manual', $paused['reason']);
        $this->assertSame($queue, file_get_contents($this->path.'.backlog'));
        $this->assertSame($before, Name::find(1)->getAttributes());
        Http::assertNothingSent();
        $this->assertSame('777', app(NameAuthorityEnrichmentService::class)->getViafCluster('777')['viafID']);
        $this->assertSame(3, app(ViafRequestBudget::class)->status()['daily_attempts']);
        Http::assertSentCount(1);
    }

    public function test_opt_out_blocks_viaf_requests_and_creates_no_state_or_retry_task(): void
    {
        config(['yarm-viaf.lookups_enabled'=>false]);
        Http::fake();
        $before=Name::find(1)->getAttributes();
        $this->assertSame('provider_disabled',app(NameAuthorityEnrichmentService::class)->enrichName(Name::find(1),true)['status']);
        $this->assertSame(403,Http::get('https://viaf.org/viaf/777')->status());
        Http::assertNothingSent();
        $this->assertSame($before,Name::find(1)->getAttributes());
        $this->assertFileDoesNotExist(config('yarm-viaf.ledger'));
        $this->assertFileDoesNotExist(config('yarm-viaf.backlog'));
        $this->assertSame(['disabled'=>true],app(ViafNameRetryService::class)->retry(25));
    }
    public function test_successful_retry_adds_only_missing_ids_and_is_idempotent(): void
    {
        $retry = app(ViafNameRetryService::class);
        $retry->defer(Name::find(1), true, new ViafDeferred(time()-1, 'Earlier limit'));
        $mock = \Mockery::mock(NameAuthorityEnrichmentService::class);
        $mock->shouldReceive('enrichName')->once()->withArgs(fn($name,$fallback,$dry)=>$name->id===1 && $fallback && $dry)
            ->andReturn(['status'=>'would_update','viaf_id'=>'777','GND_id'=>'123456','WIKIDATA_id'=>'Q1']);
        $this->app->instance(NameAuthorityEnrichmentService::class,$mock);
        $this->assertSame(['applied'=>1], $retry->retry(25)['counts']);
        $name = Name::find(1);
        $this->assertSame('777',$name->VIAF_id); $this->assertSame('Q1',$name->WIKIDATA_id);
        $this->assertSame('123456',$name->GND_id); $this->assertSame('yes',$name->checked);
        $this->assertNull($name->auto_success); $this->assertStringContainsString('Reviewed',$name->information);
        $this->assertSame(0,$retry->retry(25)['processed']);
    }
    public function test_conflicts_and_changed_names_are_not_modified(): void
    {
        $retry = app(ViafNameRetryService::class);
        $retry->defer(Name::find(1), true, new ViafDeferred(time()-1, 'Earlier limit'));
        $mock = \Mockery::mock(NameAuthorityEnrichmentService::class);
        $mock->shouldReceive('enrichName')->once()->andReturn(['status'=>'would_update','viaf_id'=>'777','GND_id'=>'654321']);
        $this->app->instance(NameAuthorityEnrichmentService::class,$mock);
        $this->assertSame(['conflict'=>1],$retry->retry(25)['counts']);
        $this->assertNull(Name::find(1)->VIAF_id);
        $retry->defer(Name::find(1), true, new ViafDeferred(time()-1,'Earlier limit'));
        DB::table('names')->where('id',1)->update(['name'=>'Edited']);
        $this->assertSame(['stale'=>1],$retry->retry(25)['counts']);
    }

    public function test_dry_run_quota_deferral_does_not_enqueue_or_modify_names(): void
    {
        Http::fake(['viaf.org/*'=>Http::response([],429,['Retry-After'=>'300'])]);
        $before = Name::find(1)->getAttributes();
        $result = app(NameAuthorityEnrichmentService::class)->enrichName(Name::find(1), false, true);
        $this->assertSame('deferred',$result['status']);
        $this->assertSame([],app(ViafNameRetryService::class)->status()['counts']);
        $this->assertSame($before,Name::find(1)->getAttributes());
    }

    public function test_scheduler_registers_a_bounded_retry_with_overlap_protection(): void
    {
        $events = array_values(array_filter(app(\Illuminate\Console\Scheduling\Schedule::class)->events(),
            fn($event)=>str_contains((string)($event->command ?? ''),'yarm:retry-viaf')));
        $this->assertCount(1,$events);
        $this->assertTrue($events[0]->withoutOverlapping);
        $this->assertSame('* * * * *',$events[0]->expression);
    }

    public function test_import_rollback_does_not_leave_retry_and_commit_publishes_it(): void
    {
        $retry = app(ViafNameRetryService::class);
        DB::beginTransaction();
        $retry->defer(Name::find(1), true, new ViafDeferred(time()+300,'Limit'));
        $this->assertSame([],$retry->status()['counts']);
        DB::rollBack();
        $this->assertSame([],$retry->status()['counts']);
        DB::transaction(function () use ($retry) {
            $retry->defer(Name::find(1), true, new ViafDeferred(time()+300,'Limit'));
        });
        $this->assertSame(['pending'=>1],$retry->status()['counts']);
    }
}
