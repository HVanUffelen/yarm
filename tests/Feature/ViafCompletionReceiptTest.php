<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Services\NameAuthorityEnrichmentService;
use Yarm\Yarm\Services\ViafCompletionReceipt;
use Yarm\Yarm\Services\ViafDeferred;
use Yarm\Yarm\Services\ViafNameRetryService;

class ViafCompletionReceiptTest extends TestCase
{
    private string $path;
    private string $previous;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = sys_get_temp_dir().'/viaf-receipt-'.bin2hex(random_bytes(8));
        $this->previous = DB::getDefaultConnection();
        config(['database.connections.viaf_receipt'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''],
            'yarm-viaf.enabled'=>true, 'yarm-viaf.lookups_enabled'=>true,
            'yarm-viaf.ledger'=>$this->path.'.quota', 'yarm-viaf.backlog'=>$this->path.'.queue',
            'yarm-viaf.daily_budget'=>800, 'yarm-viaf.manual_daily_reserve'=>0,
            'yarm-viaf.manual_rolling_30_day_reserve'=>0, 'yarm-viaf.provider_reserve'=>0]);
        DB::setDefaultConnection('viaf_receipt');
        DB::getSchemaBuilder()->create('names', function ($table) {
            $table->id(); $table->string('name'); $table->string('first_name')->nullable();
            foreach (['VIAF_id','WIKIDATA_id','ISNI_id','GND_id','ORCID_id','alternative_names','xLink',
                'nationality','gender','birth_year','death_year','WIKIDATA_image','information','checked','auto_success'] as $field) $table->text($field)->nullable();
            $table->timestamps();
        });
        DB::table('names')->insert(['id'=>1,'name'=>'Example','first_name'=>'Alice','VIAF_id'=>'777','information'=>'Personal notes']);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->path.'*') as $file) unlink($file);
        DB::setDefaultConnection($this->previous);
        DB::purge('viaf_receipt');
        parent::tearDown();
    }

    public function test_sparse_completed_lookup_is_reused_before_quota_checks_even_with_stale_caller(): void
    {
        config(['yarm-viaf.daily_budget'=>1]);
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777'])]);
        $service = app(NameAuthorityEnrichmentService::class);
        $original = Name::find(1);
        $this->assertSame('updated', $service->enrichName($original, true)['status']);
        $name = Name::find(1);
        $this->assertTrue(app(ViafCompletionReceipt::class)->has($name));
        $this->assertStringContainsString('Personal notes', $name->information);
        $before = $name->getAttributes();
        $this->assertSame('already_checked', $service->enrichName($original, true)['status']);
        $this->assertSame($before, Name::find(1)->getAttributes());
        $this->assertFileDoesNotExist($this->path.'.queue');
        Http::assertSentCount(1);
    }

    public function test_bntl_without_gnd_keeps_viaf_fallback_and_sourced_biography_with_gnd_first_enabled(): void
    {
        config(['yarm-gnd.enabled'=>true]);
        $gnd=\Mockery::mock(\Yarm\Yarm\Services\GndPersonLookup::class);
        $gnd->shouldNotReceive('lookup');$this->app->instance(\Yarm\Yarm\Services\GndPersonLookup::class,$gnd);
        $person=Name::findOrFail(1);
        $person->VIAF_id=null;
        $person->information=app(\Yarm\Yarm\Services\PersonInformation::class)->saveEditor($person->information,
            \Illuminate\Http\Request::create('/','POST',['biography_text'=>'Studied archaeology.','biography_source'=>'Source book, p. 5']));
        $person->save();
        Http::fake([
            'viaf.org/viaf/AutoSuggest*'=>Http::response(['result'=>[['viafid'=>'777','nametype'=>'personal','displayForm'=>'Example, Alice']]]),
            'viaf.org/viaf/777'=>Http::response(['viafID'=>'777']),
        ]);
        $method=new \ReflectionMethod(\Yarm\Yarm\Http\Controllers\ImportController::class,'addIdentifiers2Name');
        $method->invoke(app(\Yarm\Yarm\Http\Controllers\ImportController::class),$person,[],'BNTL');
        $person->refresh();
        $this->assertSame('777',$person->VIAF_id);
        $this->assertTrue(app(ViafCompletionReceipt::class)->has($person));
        $parts=app(\Yarm\Yarm\Services\PersonInformation::class)->split($person->information);
        $this->assertSame('Studied archaeology.',$parts['biography']['text']);
        $this->assertSame('Source book, p. 5',$parts['biography']['source']);
        $this->assertStringContainsString('Personal notes',$parts['manual']);
        $this->assertSame(1,substr_count($person->information,'[YARM_EDITOR_BIOGRAPHY_START]'));
        $this->assertSame('already_checked',app(NameAuthorityEnrichmentService::class)->enrichName($person,true)['status']);
        Http::assertSentCount(2);
    }

    public function test_bulk_sync_reuses_same_receipt_but_manual_lookup_still_requests_data(): void
    {
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777'])]);
        $service = app(NameAuthorityEnrichmentService::class);
        $service->enrichName(Name::find(1));
        $result = $service->sync(collect([['name_id'=>1,'name'=>'Example','first_name'=>'Alice','roles'=>'author','work_count'=>3]]));
        $this->assertSame('already_checked', $result[0]['status']);
        $this->assertSame('777', $result[0]['viaf_id']);
        $this->assertSame('author', $result[0]['roles']);
        Http::assertSentCount(1);
        $this->assertSame('777', $service->getViafCluster('777')['viafID']);
        Http::assertSentCount(2);
    }

    public function test_newly_discovered_viaf_gets_a_receipt_and_is_not_looked_up_again(): void
    {
        DB::table('names')->where('id',1)->update(['VIAF_id'=>null]);
        Http::fake([
            'viaf.org/viaf/AutoSuggest*'=>Http::response(['result'=>[['viafid'=>'777','nametype'=>'personal','displayForm'=>'Example, Alice']]]),
            'viaf.org/viaf/777'=>Http::response(['viafID'=>'777']),
        ]);
        $service = app(NameAuthorityEnrichmentService::class);
        $this->assertSame('updated', $service->enrichName(Name::find(1), true)['status']);
        $this->assertTrue(app(ViafCompletionReceipt::class)->has(Name::find(1)));
        $this->assertSame('already_checked', $service->enrichName(Name::find(1), true)['status']);
        Http::assertSentCount(2);
    }

    public function test_bulk_tool_checks_known_cluster_once_without_a_name_search(): void
    {
        Http::fake(['viaf.org/viaf/777'=>Http::response(['viafID'=>'777'])]);
        $service = app(NameAuthorityEnrichmentService::class);
        $rows = collect([['name_id'=>1,'name'=>'Example','first_name'=>'Alice','roles'=>'translator']]);
        $this->assertSame('updated', $service->sync($rows)[0]['status']);
        $this->assertSame('already_checked', $service->sync($rows)[0]['status']);
        $this->assertTrue(app(ViafCompletionReceipt::class)->has(Name::find(1)));
        Http::assertSentCount(1);
    }

    public function test_ambiguous_search_does_not_write_a_completion_receipt(): void
    {
        DB::table('names')->where('id',1)->update(['VIAF_id'=>null]);
        Http::fake([
            'viaf.org/viaf/AutoSuggest*'=>Http::response(['result'=>[
                ['viafid'=>'777','nametype'=>'personal'], ['viafid'=>'888','nametype'=>'personal'],
            ]]),
            'www.wikidata.org/*'=>Http::response(['search'=>[]]),
        ]);
        $result = app(NameAuthorityEnrichmentService::class)->enrichName(Name::find(1), true);
        $this->assertSame('ambiguous', $result['status']);
        $this->assertFalse(app(ViafCompletionReceipt::class)->has(Name::find(1)));
        $this->assertNull(Name::find(1)->VIAF_id);
    }

    public function test_failed_and_dry_run_checks_do_not_write_completion_receipts(): void
    {
        Http::fake(['viaf.org/*'=>Http::sequence()->push(['viafID'=>'777'])->push([],429,['Retry-After'=>'300'])]);
        $service = app(NameAuthorityEnrichmentService::class);
        $before = Name::find(1)->getAttributes();
        $result = $service->enrichName(Name::find(1), false, true);
        $this->assertSame('would_update', $result['status']);
        $this->assertSame('777', $result['viaf_checked_id']);
        $this->assertSame($before, Name::find(1)->getAttributes());
        $this->assertSame('deferred', $service->enrichName(Name::find(1))['status']);
        $this->assertFalse(app(ViafCompletionReceipt::class)->has(Name::find(1)));
    }

    public function test_wrong_cluster_response_does_not_write_a_receipt(): void
    {
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'888'])]);
        try {
            app(NameAuthorityEnrichmentService::class)->enrichName(Name::find(1));
            $this->fail('Expected cluster mismatch.');
        } catch (\UnexpectedValueException) {}
        $this->assertFalse(app(ViafCompletionReceipt::class)->has(Name::find(1)));
    }

    public function test_receipt_is_bound_to_person_and_viaf_id_and_not_generic_notes(): void
    {
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777'])]);
        app(NameAuthorityEnrichmentService::class)->enrichName(Name::find(1));
        $receipt = app(ViafCompletionReceipt::class);
        $name = Name::find(1);
        $name->VIAF_id = '888';
        $this->assertFalse($receipt->has($name));
        $other = $name->replicate(); $other->id = 2; $other->exists = true; $other->VIAF_id = '777';
        $this->assertFalse($receipt->has($other));
        $name->VIAF_id = '777'; $name->information = 'Data created on 2026-11-05. VIAF info present.';
        $this->assertFalse($receipt->has($name));
    }

    public function test_retry_writes_both_receipts_and_later_import_skips(): void
    {
        $retry = app(ViafNameRetryService::class);
        $retry->defer(Name::find(1), false, new ViafDeferred(time()-1, 'Earlier limit'));
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777'])]);
        $this->assertSame(['applied'=>1], $retry->retry(25)['counts']);
        $name = Name::find(1);
        $this->assertTrue(app(ViafCompletionReceipt::class)->has($name));
        $this->assertStringContainsString('YARM deferred VIAF retry', $name->information);
        $this->assertSame('already_checked', app(NameAuthorityEnrichmentService::class)->enrichName($name, true)['status']);
        Http::assertSentCount(1);
    }

    public function test_pending_task_is_retired_using_import_receipt_even_when_quota_is_paused(): void
    {
        $retry = app(ViafNameRetryService::class);
        $retry->defer(Name::find(1), false, new ViafDeferred(time()-1, 'Earlier limit'));
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777'])]);
        app(NameAuthorityEnrichmentService::class)->enrichName(Name::find(1));
        config(['yarm-viaf.daily_budget'=>1]);
        $this->assertSame(['already_checked'=>1], $retry->retry(25)['counts']);
        $this->assertSame(0, $retry->retry(25)['processed']);
        Http::assertSentCount(1);
    }

    public function test_rollback_does_not_leave_a_completion_receipt(): void
    {
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777'])]);
        DB::beginTransaction();
        app(NameAuthorityEnrichmentService::class)->enrichName(Name::find(1));
        $this->assertTrue(app(ViafCompletionReceipt::class)->has(Name::find(1)));
        DB::rollBack();
        $this->assertFalse(app(ViafCompletionReceipt::class)->has(Name::find(1)));
    }

    public function test_explicit_refresh_bypasses_receipt_and_dry_run_still_preserves_data(): void
    {
        Http::fake(['viaf.org/*'=>Http::sequence()->push(['viafID'=>'777'])
            ->push(['viafID'=>'777','birthDate'=>'1900'])->push(['viafID'=>'777','birthDate'=>'1900'])]);
        $service = app(NameAuthorityEnrichmentService::class);
        $service->enrichName(Name::find(1));
        $before = Name::find(1)->getAttributes();
        $rows = collect([['name_id'=>1,'name'=>'Example','first_name'=>'Alice']]);
        $this->assertSame('already_checked', $service->sync($rows)[0]['status']);
        $this->assertSame('would_update', $service->sync($rows, true, null, true)[0]['status']);
        $this->assertSame($before, Name::find(1)->getAttributes());
        $this->assertSame('updated', $service->enrichName(Name::find(1), false, false, true)['status']);
        $this->assertSame('1900', Name::find(1)->birth_year);
        Http::assertSentCount(3);
    }

    public function test_deferred_explicit_refresh_retains_intent_until_retry_and_does_not_bypass_quota(): void
    {
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777'])]);
        $service = app(NameAuthorityEnrichmentService::class);
        $service->enrichName(Name::find(1));
        config(['yarm-viaf.daily_budget'=>1]);
        $this->assertSame('deferred', $service->enrichName(Name::find(1), false, false, true)['status']);
        $queue = json_decode(file_get_contents($this->path.'.queue'), true);
        $this->assertTrue($queue['names']['1']['refresh']);
        $this->assertTrue(app(ViafCompletionReceipt::class)->has(Name::find(1)));
        Http::assertSentCount(1);
        // Only temporary fixture state is advanced; production quotas never reset.
        $queue['names']['1']['next_at'] = time()-1;
        file_put_contents($this->path.'.queue', json_encode($queue));
        file_put_contents($this->path.'.quota', json_encode(['attempts'=>[]]));
        $this->assertSame(['applied'=>1], app(ViafNameRetryService::class)->retry(25)['counts']);
        Http::assertSentCount(2);
    }

    public function test_adminnames_services_support_explicit_refresh_of_known_cluster_identifiers(): void
    {
        $classes = [\Yarm\Adminnames\Services\AllNamesViafFillService::class,
            \Yarm\Adminnames\Services\DutchLiteratureViafFillService::class];
        if (!class_exists($classes[0])) $this->markTestSkipped('Optional Adminnames package not installed.');
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777','sources'=>['source'=>[['content'=>'DNB|123456']]]])]);
        $rows = collect([['name_id'=>1,'name'=>'Example','first_name'=>'Alice']]);
        app(NameAuthorityEnrichmentService::class)->enrichName(Name::find(1));
        foreach ($classes as $class) {
            $service = app($class);
            $this->assertSame('already_checked', $service->sync($rows)[0]['status']);
            $result = $service->sync($rows, true, null, true)[0];
            $this->assertSame('would_update', $result['status']);
            $this->assertSame('123456', $result['GND_id']);
        }
        Http::assertSentCount(3);
    }
}
