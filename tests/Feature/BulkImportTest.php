<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Yarm\Yarm\Models\BulkImportRun;
use Yarm\Yarm\Services\BulkImportAdapter;
use Yarm\Yarm\Services\BulkImportService;
use Yarm\Yarm\Services\BulkMarcReader;
use Yarm\Yarm\Services\ImportProfileService;

class BulkImportTest extends TestCase
{
    private string $previous;
    private BulkImportService $bulk;
    protected function setUp(): void
    {
        parent::setUp();
        $this->previous=DB::getDefaultConnection();
        config(['database.connections.bulk_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''],
            'yarm.background_imports'=>true,'queue.default'=>'database']);
        DB::setDefaultConnection('bulk_test');
        $migration=require __DIR__.'/../../src/database/migrations/2026_12_03_100000_create_yarm_bulk_import_tables.php';
        $migration->up();
        DB::getSchemaBuilder()->create('bulk_written',fn ($t)=>$t->string('source_id')->unique());
        Storage::fake('local'); Queue::fake();
        $this->mock(ImportProfileService::class,function ($m) {
            $m->shouldReceive('profileForSource')->andReturnUsing(fn ($s)=>['key'=>$s,'marc_normalization'=>['skip_redundant_sets'=>$s==='ANL']]);
            $m->shouldReceive('importDisabledReason')->andReturn(null);
        });
        $this->bulk=app(BulkImportService::class);
    }
    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->previous); DB::purge('bulk_test'); parent::tearDown();
    }
    private function record(string $id,string $extra=''): string
    {
        return '<record xmlns="http://www.loc.gov/MARC21/slim"><leader>00000nam a2200000 i 4500</leader><controlfield tag="001">'.$id.'</controlfield><datafield tag="245"><subfield code="a">Title</subfield></datafield>'.$extra.'</record>';
    }
    private function makeRun(array $records,string $source='ANL'): BulkImportRun
    {
        $path='yarm/bulk-imports/test-'.uniqid().'.xml';
        Storage::disk('local')->put($path,'<collection xmlns="http://www.loc.gov/MARC21/slim">'.implode('',$records).'</collection>');
        return BulkImportRun::create(['source'=>$source,'source_path'=>$path,'user_id'=>1,'policy_sha256'=>$this->bulk->policy($source)]);
    }
    public function test_bounded_jobs_resume_without_repeating_committed_records_for_both_profiles(): void
    {
        $calls=[];
        $this->mock(BulkImportAdapter::class,function ($m) use (&$calls) { $m->shouldReceive('import')->andReturnUsing(function ($xml,$source,$id) use (&$calls) {
            $calls[]=$source.':'.$id; DB::table('bulk_written')->insert(['source_id'=>$source.':'.$id]);
            return ['status'=>'imported','ref_id'=>123,'message'=>'Imported'];
        }); });
        foreach (['ANL','DNB'] as $profile) {
            $run=$this->makeRun(array_map(fn ($n)=>$this->record('R'.$n),range(1,13)),$profile);
            $this->bulk->stage($run);
            $this->assertSame(13,$run->fresh()->total);
            $this->bulk->process($run->fresh());
            $this->assertSame(10,$this->bulk->counts($run->id)['imported']);
            $this->bulk->control($run->fresh(),'pause'); $this->bulk->process($run->fresh());
            $this->assertSame(10,$this->bulk->counts($run->id)['imported']);
            $this->bulk->control($run->fresh(),'resume'); $this->bulk->process($run->fresh());
            $this->assertSame('completed',$run->fresh()->status);
            $this->bulk->process($run->fresh());
            $this->assertSame(13,$this->bulk->counts($run->id)['imported']);
        }
        $this->assertCount(26,$calls); $this->assertCount(26,array_unique($calls));
    }
    public function test_receipt_is_atomic_and_failed_only_retry_preserves_other_outcomes(): void
    {
        $run=$this->makeRun([$this->record('good'),$this->record('bad'),$this->record('skip')]);
        $this->bulk->stage($run); $fail=true;
        $this->mock(BulkImportAdapter::class,function ($m) use (&$fail) { $m->shouldReceive('import')->andReturnUsing(function ($xml,$source,$id) use (&$fail) {
            if ($id==='skip') return ['status'=>'skipped','message'=>'Translation evidence missing'];
            DB::table('bulk_written')->insert(['source_id'=>$id]);
            if ($id==='bad' && $fail) throw new \RuntimeException('simulated interruption before receipt');
            return ['status'=>'imported','ref_id'=>9];
        }); });
        $this->bulk->process($run->fresh());
        $this->assertSame(['good'],DB::table('bulk_written')->pluck('source_id')->all());
        $this->assertSame('completed_with_failures',$run->fresh()->status);
        $this->assertSame(1,$this->bulk->counts($run->id)['failed']);
        $fail=false; $this->bulk->control($run->fresh(),'retry'); $this->bulk->process($run->fresh());
        $this->assertSame(2,DB::table('bulk_written')->count());
        $this->assertSame(2,DB::table('yarm_bulk_import_items')->where('source_id','bad')->value('attempts'));
        $this->assertSame(1,$this->bulk->counts($run->id)['skipped']);
    }
    public function test_staging_can_restart_but_changed_source_and_duplicate_ids_stop_before_import(): void
    {
        $run=$this->makeRun([$this->record('A'),$this->record('B')]);
        $this->bulk->stage($run); $this->bulk->stage($run->fresh());
        $this->assertSame(2,DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->count());
        Storage::disk('local')->append($run->source_path,'changed');
        try { $this->bulk->stage($run->fresh()); $this->fail('Changed source accepted'); }
        catch (\RuntimeException $e) { $this->assertStringContainsString('changed',$e->getMessage()); }
        $duplicate=$this->makeRun([$this->record('same'),$this->record('same')]);
        try { $this->bulk->stage($duplicate); $this->fail('Duplicate identity accepted'); }
        catch (\RuntimeException $e) { $this->assertStringContainsString('Duplicate',$e->getMessage()); }
        $this->assertNull($duplicate->fresh()->staged_at);
        $this->assertSame(0,DB::table('bulk_written')->count());
    }
    public function test_cross_batch_set_volume_context_preserves_existing_policy_and_archives(): void
    {
        $set=$this->record('SET');
        $volume=$this->record('VOL','<datafield tag="773"><subfield code="w">SET</subfield><subfield code="q">1</subfield></datafield>');
        $volume=str_replace('</datafield><datafield tag="773">','<subfield code="n">1</subfield></datafield><datafield tag="773">',$volume);
        $run=$this->makeRun(array_merge([$set],array_map(fn ($n)=>$this->record('gap'.$n),range(1,30)),[$volume]));
        $this->bulk->stage($run);
        $item=DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->where('source_id','VOL')->first();
        $context=$this->bulk->context($run,$item);
        $doc=new \DOMDocument; $doc->loadXML($context);
        $policy=app(\Yarm\CatalogImport\Services\CatalogMarcSetVolumes::class)->assess($doc);
        $this->assertCount(2,$policy);
        $decisions=[]; foreach ($policy as $node) $decisions[]=$policy[$node]['decision'];
        sort($decisions); $this->assertSame(['keep_volume','skip_set'],$decisions);
        $this->assertSame(2,$doc->getElementsByTagNameNS('http://www.loc.gov/MARC21/slim','record')->length);
        $original=new \DOMDocument; $original->loadXML($set);
        foreach ($policy as $node) if ($policy[$node]['decision']==='keep_volume') {
            $this->assertSame(hash('sha256',$original->documentElement->C14N()),$policy[$node]['set_records'][0]['sha256']);
        }
    }
    public function test_reader_rejects_malformed_xml_and_dtd(): void
    {
        foreach (['<!DOCTYPE collection [<!ENTITY x SYSTEM "file:///etc/passwd">]><collection/>','<collection>'.$this->record('x')] as $xml) {
            $path=Storage::disk('local')->path('bad.xml'); file_put_contents($path,$xml);
            try { iterator_to_array(app(BulkMarcReader::class)->records($path)); $this->fail('Invalid XML accepted'); }
            catch (\RuntimeException) { $this->assertTrue(true); }
        }
    }

    public function test_owner_access_and_active_lease_block_competing_work_and_controls(): void
    {
        $run=$this->makeRun([$this->record('one')]);
        $user=new \App\Models\User; $user->forceFill(['id'=>2,'enabled'=>'true']); $user->setRelation('roles',collect());
        $this->actingAs($user); \Illuminate\Support\Facades\Gate::define('admin',fn()=>false);
        try { $this->bulk->authorize($run); $this->fail('Other owner granted access'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame(403,$e->getStatusCode()); }
        $user->id=1; $this->bulk->authorize($run); $this->assertTrue(true);
        $run->update(['lease_token'=>'other-worker','lease_until'=>now()->addMinutes(10)]);
        $this->bulk->work($run->id);
        $this->assertSame(0,DB::table('yarm_bulk_import_items')->count());
        try { $this->bulk->control($run->fresh(),'resume'); $this->fail('Active worker resumed twice'); }
        catch (\RuntimeException $e) { $this->assertStringContainsString('lease',$e->getMessage()); }
        $this->bulk->control($run->fresh(),'pause'); $this->assertSame('paused',$run->fresh()->status);
    }

    public function test_source_file_is_stored_privately_and_queue_has_only_the_run_id(): void
    {
        $path=Storage::disk('local')->path('upload.xml'); file_put_contents($path,'<collection>'.$this->record('one').'</collection>');
        $run=$this->bulk->create($path,'DNB',1);
        $this->assertStringStartsWith('yarm/bulk-imports/',$run->source_path);
        $this->assertSame(file_get_contents($path),Storage::disk('local')->get($run->source_path));
        Queue::assertPushed(\Yarm\Yarm\Jobs\ProcessBulkImportJob::class,fn($job)=>$job->runId===$run->id && $job->queue==='bulk-imports');
        $this->assertNull($run->staged_at);
    }

    public function test_failed_outcome_rolls_back_partial_adapter_writes(): void
    {
        $run=$this->makeRun([$this->record('bad')]); $this->bulk->stage($run);
        $this->mock(BulkImportAdapter::class,fn($m)=>$m->shouldReceive('import')->andReturnUsing(function () {
            DB::table('bulk_written')->insert(['source_id'=>'partial']);
            return ['status'=>'failed','message'=>'Save failed'];
        }));
        $this->bulk->process($run->fresh());
        $this->assertSame(0,DB::table('bulk_written')->count());
        $this->assertSame(1,$this->bulk->counts($run->id)['failed']);
    }

    public function test_post_commit_failure_keeps_success_receipt_and_does_not_repeat_import(): void
    {
        $run=$this->makeRun([$this->record('committed')]); $this->bulk->stage($run);
        $this->mock(BulkImportAdapter::class,fn($m)=>$m->shouldReceive('import')->once()->andReturnUsing(function () {
            DB::table('bulk_written')->insert(['source_id'=>'committed']);
            DB::afterCommit(fn()=>throw new \RuntimeException('post-commit fixture failure'));
            return ['status'=>'imported','ref_id'=>7];
        }));
        $this->bulk->process($run->fresh()); $this->bulk->process($run->fresh());
        $this->assertSame(1,DB::table('bulk_written')->count());
        $this->assertSame(1,$this->bulk->counts($run->id)['imported']);
        $this->assertStringContainsString('post-commit task requires review',DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->value('message'));
    }

    public function test_real_controller_adapter_selects_target_and_forwards_profile_to_shared_persistence(): void
    {
        foreach (['ANL','DNB'] as $profile) {
            $conversion=\Mockery::mock(\Yarm\Yarm\Services\ImportConversionService::class);
            $conversion->shouldReceive('marc2Mods')->once()->with('context-xml',$profile)->andReturn('mods');
            $conversion->shouldReceive('mods2Yarm')->once()->with('mods','MARC','context-xml')->andReturn([
                ['marc_record_identifier'=>'context','title'=>'Related set'],['marc_record_identifier'=>'target','title'=>'Volume'],
            ]);
            $this->app->instance(\Yarm\Yarm\Services\ImportConversionService::class,$conversion);
            $persistence=\Mockery::mock(\Yarm\Yarm\Services\ImportPersistenceService::class);
            $persistence->shouldReceive('importData')->once()->andReturn(123);
            $persistence->shouldReceive('writeDataToDB')->once()->andReturnUsing(function ($items,$request,$start,$count,$import) use ($profile) {
                $this->assertCount(1,$items); $this->assertSame('target',$items[0]['marc_record_identifier']);
                $this->assertSame($profile,$request->input('datasource'));
                $this->assertSame(123,$import($items[0],$profile));
                return [[],0,'',0,1,123,0,0,[],0,[]];
            });
            $this->app->instance(\Yarm\Yarm\Services\ImportPersistenceService::class,$persistence);
            $result=app(\Yarm\Yarm\Http\Controllers\ImportController::class)->importBulkMarcRecord('context-xml',$profile,'target');
            $this->assertSame(['status'=>'imported','ref_id'=>123,'message'=>'Imported.'],$result);
        }
    }

    public function test_http_controls_and_downloads_require_owner_and_import_permission(): void
    {
        $this->withoutMiddleware([\Yarm\Yarm\Middleware\LoadUserRelations::class,\Yarm\Yarm\Middleware\SetUserLanguage::class]);
        $run=$this->makeRun([$this->record('one')]); $this->bulk->stage($run);
        DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->update(['status'=>'failed','message'=>'Needs review']);
        $user=new \App\Models\User; $user->forceFill(['id'=>2,'enabled'=>'true']); $user->setRelation('roles',collect());
        $this->actingAs($user);
        \Illuminate\Support\Facades\Gate::define('import-ref',fn()=>true);
        \Illuminate\Support\Facades\Gate::define('admin',fn()=>false);
        $this->get(route('bulkImportsShow',$run->id))->assertForbidden();
        $this->postJson(route('bulkImportsControl',$run->id),['action'=>'retry'])->assertForbidden();
        $this->get(route('bulkImportsDownload',$run->id))->assertForbidden();
        $user->id=1;
        $response=$this->get(route('bulkImportsDownload',$run->id))->assertOk();
        $xml=$response->streamedContent(); $this->assertStringContainsString('one',$xml);
        $doc=new \DOMDocument; $this->assertTrue($doc->loadXML($xml));
        $this->postJson(route('bulkImportsControl',$run->id),['action'=>'invalid'])->assertUnprocessable();
        \Illuminate\Support\Facades\Gate::define('import-ref',fn()=>false);
        $this->postJson(route('bulkImportsControl',$run->id),['action'=>'retry'])->assertForbidden();
    }

    public function test_policy_change_stops_worker_before_any_record_write(): void
    {
        $run=$this->makeRun([$this->record('one')]); $this->bulk->stage($run);
        $user=new \App\Models\User; $user->forceFill(['id'=>1,'enabled'=>'true']);
        \Illuminate\Support\Facades\Auth::shouldReceive('loginUsingId')->with(1)->andReturn(true);
        \Illuminate\Support\Facades\Auth::shouldReceive('user')->andReturn($user);
        \Illuminate\Support\Facades\Auth::shouldReceive('logout')->andReturn(null);
        \Illuminate\Support\Facades\Gate::shouldReceive('allows')->with('import-ref')->andReturn(true);
        config(['yarm-import-reviews.test_revision'=>'changed']);
        $this->bulk->work($run->id);
        $this->assertSame('interrupted',$run->fresh()->status);
        $this->assertStringContainsString('policy changed',$run->fresh()->error);
        $this->assertSame(1,$this->bulk->counts($run->id)['pending']);
        $this->assertNull($run->fresh()->lease_until);
        $this->assertSame(0,DB::table('bulk_written')->count());
    }

    public function test_malformed_tail_leaves_staged_receipts_but_no_bibliographic_writes(): void
    {
        $run=$this->makeRun(array_map(fn($n)=>$this->record('R'.$n),range(1,110)));
        $path=Storage::disk('local')->path($run->source_path);
        file_put_contents($path,str_replace('</collection>','<broken>',$xml=Storage::disk('local')->get($run->source_path)));
        try { $this->bulk->stage($run); $this->fail('Malformed tail accepted'); }
        catch (\RuntimeException) { $this->assertNull($run->fresh()->staged_at); }
        $this->assertGreaterThanOrEqual(100,DB::table('yarm_bulk_import_items')->where('run_id',$run->id)->count());
        $this->assertSame(0,DB::table('bulk_written')->count());
    }
}
