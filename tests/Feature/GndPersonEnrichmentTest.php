<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Services\GndPersonLookup;
use Yarm\Yarm\Services\GndPersonMapper;
use Yarm\Yarm\Services\GndPersonEnrichment;

class GndPersonEnrichmentTest extends TestCase
{
    private string $previous;
    protected function setUp(): void
    {
        parent::setUp();$this->previous=DB::getDefaultConnection();
        config(['database.connections.gnd_enrich'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);DB::setDefaultConnection('gnd_enrich');
        DB::getSchemaBuilder()->create('names',function($t){$t->id();foreach(['name','GND_id','VIAF_id','birth_year','death_year','gender','alternative_names','information','checked','auto_success','nationality'] as $f)$t->text($f)->nullable();$t->timestamps();});
    }
    protected function tearDown(): void {DB::setDefaultConnection($this->previous);DB::purge('gnd_enrich');parent::tearDown();}
    private function lookupFixture(): array
    {
        return ['status'=>'found','canonical_id'=>'118793527','provenance'=>['source_url'=>'https://lobid.org/gnd/118793527.json','retrieved_at'=>'2026-11-23T00:00:00Z'],
            'data'=>['dateOfBirth'=>['1847-08-20'],'dateOfDeath'=>['1912-05-19'],
                'gender'=>[['id'=>'https://d-nb.info/standards/vocab/gnd/gender#male']],
                'variantName'=>['Prus, Bolesław'],'professionOrOccupation'=>[['label'=>'Schriftsteller']],
                'biographicalOrHistoricalInformation'=>['Source biography'],
                'geographicAreaCode'=>[['label'=>'Polen']],
                'sameAs'=>[['id'=>'http://viaf.org/viaf/64016160']]]];
    }
    private function service(): GndPersonEnrichment
    {
        $client=\Mockery::mock(GndPersonLookup::class);$client->shouldReceive('lookup')->andReturn($this->lookupFixture());
        return new GndPersonEnrichment($client,new GndPersonMapper());
    }
    public function test_fill_missing_fields_preserve_conflicts_manual_notes_and_viaf_state(): void
    {
        $n=Name::create(['name'=>'Prus','GND_id'=>'118793527','birth_year'=>'1848','information'=>'Manual note'."\n".'[existing VIAF marker]']);
        $s=$this->service();$r=$s->enrich($n);$n->refresh();
        $this->assertSame('updated',$r['status']);$this->assertSame('1848',$n->birth_year);$this->assertSame('1912',$n->death_year);$this->assertSame('b',$n->gender);
        $this->assertNull($n->nationality);$this->assertNull($n->VIAF_id);$this->assertNull($n->checked);$this->assertNull($n->auto_success);
        $this->assertStringStartsWith("Manual note\n[existing VIAF marker]",$n->information);
        $this->assertStringContainsString('Schriftsteller',$n->information);$this->assertStringContainsString('Source biography',$n->information);
        $this->assertStringContainsString('inherited',$n->information);$this->assertArrayHasKey('birth_year',$r['conflicts']);
        $this->assertSame('unchanged',$s->enrich($n)['status']);$this->assertSame(1,substr_count($n->fresh()->information,GndPersonEnrichment::START));
    }
    public function test_dry_run_and_malformed_notes_do_not_write_and_mapper_rejects_ambiguous_dates(): void
    {
        $n=Name::create(['name'=>'Example','GND_id'=>'118793527']);$s=$this->service();
        $this->assertSame('would_update',$s->enrich($n,true)['status']);$this->assertNull($n->fresh()->death_year);
        $n->information=GndPersonEnrichment::START.' manual text';$n->save();
        $this->assertSame('invalid_note_block',$s->enrich($n)['status']);$this->assertNull($n->fresh()->death_year);
        $data=$this->lookupFixture();$data['data']['dateOfBirth']=['1847','1848'];
        $this->assertArrayNotHasKey('birth_year',(new GndPersonMapper())->map($data)['fields']);
    }

    public function test_shared_gnd_path_runs_before_disabled_viaf_for_each_catalog_profile(): void
    {
        config(['yarm-gnd.enabled'=>true,'yarm-viaf.lookups_enabled'=>false]);
        $this->app->instance(GndPersonEnrichment::class,$this->service());
        $controller=app(\Yarm\Yarm\Http\Controllers\ImportController::class);
        $method=new \ReflectionMethod($controller,'addIdentifiers2Name');
        foreach (['ANL','UBW','DNB','BNTL'] as $source) {
            $n=Name::create(['name'=>$source,'GND_id'=>'118793527','VIAF_id'=>'777']);
            $method->invoke($controller,$n,[],$source);
            $n->refresh();$this->assertSame('1912',$n->death_year,$source);
            $this->assertSame('777',$n->VIAF_id);$this->assertNull($n->auto_success);
            $this->assertStringContainsString(GndPersonEnrichment::START,$n->information);
        }
        $n=Name::create(['name'=>'Without GND']);
        $result=app(\Yarm\Yarm\Services\NameAuthorityEnrichmentService::class)->enrichName($n,true);
        $this->assertSame('provider_disabled',$result['status']);
        config(['yarm-viaf.lookups_enabled'=>true,'yarm-viaf.enabled'=>false]);
        $fallback=new class(app(\Yarm\Yarm\Services\NameAuthorityIdentifierRegistry::class)) extends \Yarm\Yarm\Services\NameAuthorityEnrichmentService {
            protected function processRow(array $row,bool $dryRun): array {return ['status'=>'fallback_used'];}
        };
        $this->assertSame('fallback_used',$fallback->enrichName($n,true)['status']);
    }

    public function test_gnd_pause_returns_retry_time_without_entering_viaf_workflow(): void
    {
        config(['yarm-gnd.enabled'=>true,'yarm-viaf.lookups_enabled'=>false]);
        $retry=time()+120;$service=\Mockery::mock(GndPersonEnrichment::class);
        $service->shouldReceive('enrich')->once()->andReturn(['status'=>'deferred','retry_at'=>$retry]);
        $this->app->instance(GndPersonEnrichment::class,$service);
        $queue=\Mockery::mock(\Yarm\Yarm\Services\GndPersonRetryService::class);
        $queue->shouldReceive('defer')->once();$this->app->instance(\Yarm\Yarm\Services\GndPersonRetryService::class,$queue);
        $n=Name::create(['name'=>'Paused','GND_id'=>'118793527']);
        $r=app(\Yarm\Yarm\Services\NameAuthorityEnrichmentService::class)->enrichName($n);
        $this->assertSame('deferred',$r['status']);$this->assertSame('gnd_id',$r['source']);
        $this->assertSame($retry,$r['retry_at']);$this->assertNull($n->fresh()->information);
    }

    public function test_durable_queue_deduplicates_recovers_and_preserves_edits(): void
    {
        $path=sys_get_temp_dir().'/gnd-queue-'.bin2hex(random_bytes(8));
        config(['yarm-gnd.enabled'=>true,'yarm-gnd.backlog'=>$path]);
        try {
            $queue=new \Yarm\Yarm\Services\GndPersonRetryService(new \Yarm\Yarm\Services\LockedJsonState());
            $n=Name::create(['name'=>'Queued','GND_id'=>'118793527']);
            $queue->defer($n,time()-1);$queue->defer($n,time()-1);
            $this->assertSame(['pending'=>1],$queue->status());
            $this->app->instance(GndPersonEnrichment::class,$this->service());
            $restarted=new \Yarm\Yarm\Services\GndPersonRetryService(new \Yarm\Yarm\Services\LockedJsonState());
            $result=$restarted->retry(1);$this->assertSame(1,$result['processed']);
            $this->assertSame(['completed'=>1],$result['counts']);$this->assertSame('1912',$n->fresh()->death_year);
            $this->assertSame(0,$queue->retry(1)['processed']);
            $changed=Name::create(['name'=>'Edited','GND_id'=>'118793527']);$queue->defer($changed,time()-1);
            $changed->birth_year='1900';$changed->save();
            $this->assertSame(1,$queue->retry(1)['counts']['stale']);$this->assertNull($changed->fresh()->death_year);
            $paused=Name::create(['name'=>'Future','GND_id'=>'118793527']);$queue->defer($paused,time()+120);
            $this->assertSame(0,$queue->retry(1)['processed']);
            DB::beginTransaction();$rolled=Name::create(['name'=>'Rolled back','GND_id'=>'118793527']);$queue->defer($rolled,time()-1);DB::rollBack();
            $this->assertSame(1,$queue->status()['pending']);
        } finally {foreach(glob($path.'*') as $file) unlink($file);}
    }

    public function test_retry_worker_lease_prevents_overlapping_delivery_and_keeps_provider_pause_pending(): void
    {
        $path=sys_get_temp_dir().'/gnd-lease-'.bin2hex(random_bytes(8));config(['yarm-gnd.enabled'=>true,'yarm-gnd.backlog'=>$path]);
        try {
            $q=new \Yarm\Yarm\Services\GndPersonRetryService(new \Yarm\Yarm\Services\LockedJsonState());
            $n=Name::create(['name'=>'Concurrent','GND_id'=>'118793527']);$q->defer($n,time()-1);
            $service=\Mockery::mock(GndPersonEnrichment::class);
            $service->shouldReceive('enrich')->once()->andReturnUsing(function()use($q){
                $this->assertSame(0,$q->retry(1)['processed']);return ['status'=>'deferred','retry_at'=>time()+120];
            });$this->app->instance(GndPersonEnrichment::class,$service);
            $this->assertSame(['pending'=>1],$q->retry(1)['counts']);$this->assertSame(0,$q->retry(1)['processed']);
            config(['yarm-gnd.enabled'=>false]);$this->assertSame(0,$q->retry(1)['processed']);
            $this->artisan('yarm:retry-gnd',['--status'=>true])->assertExitCode(0);
            $this->artisan('yarm:retry-gnd',['--limit'=>101])->assertExitCode(1);
        } finally {foreach(glob($path.'*') as $file) unlink($file);}
    }
}
