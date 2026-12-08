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
        $supplement=\Mockery::mock(\Yarm\Yarm\Services\GndWikidataSupplement::class);
        $supplement->shouldReceive('supplement')->andReturn(['status'=>'not_available','fields'=>[]]);
        $this->app->instance(\Yarm\Yarm\Services\GndWikidataSupplement::class,$supplement);
        config(['database.connections.gnd_enrich'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);DB::setDefaultConnection('gnd_enrich');
        DB::getSchemaBuilder()->create('names',function($t){$t->id();foreach(['name','first_name','GND_id','VIAF_id','WIKIDATA_id','ISNI_id','ORCID_id','birth_year','death_year','gender','alternative_names','information','checked','auto_success','nationality','xLink','WIKIDATA_image'] as $f)$t->text($f)->nullable();$t->timestamps();});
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

    public function test_large_supplement_with_existing_history_is_losslessly_stored_and_read(): void
    {
        $links=[];foreach(range(1,216) as $i)$links[]=['authority'=>'Wikipedia',
            'identifier'=>str_repeat('Leonardo da Vinci ',5).$i,'language'=>'en',
            'uri'=>'https://en.wikipedia.org/wiki/'.str_repeat('Leonardo_',12).$i,
            'asserted_by'=>'Wikidata','verification'=>'inherited','linked_by'=>'GND'];
        $supplement=\Mockery::mock(\Yarm\Yarm\Services\GndWikidataSupplement::class);
        $supplement->shouldReceive('supplement')->andReturn(['status'=>'found','fields'=>[],
            'wikipedia_links'=>$links,'provenance'=>['source_url'=>'https://www.wikidata.org/wiki/Special:EntityData/Q762.json']]);
        $lookup=\Mockery::mock(GndPersonLookup::class);$lookup->shouldReceive('lookup')->andReturn($this->lookupFixture());
        $history=str_repeat('Retained history. ',2100);
        $name=Name::create(['name'=>'Leonardo','GND_id'=>'118793527','information'=>$history]);
        $service=new GndPersonEnrichment($lookup,new GndPersonMapper,$supplement);
        $this->assertSame('updated',$service->enrich($name)['status']);$name->refresh();
        $parts=app(\Yarm\Yarm\Services\PersonInformation::class)->split($name->information);
        $this->assertTrue($parts['editable']);
        $this->assertSame(rtrim($history),$parts['manual']);
        $this->assertSame($links,$parts['gnd']['wikidata_supplement']['wikipedia_links']);
        $this->assertLessThanOrEqual(65535,strlen($name->information));
        $this->assertSame('unchanged',$service->enrich($name)['status']);
        $this->assertSame($links,app(\Yarm\Yarm\Services\PersonInformation::class)->split($name->fresh()->information)['gnd']['wikidata_supplement']['wikipedia_links']);
    }

    public function test_large_link_supplement_fits_without_duplicate_display_projection(): void
    {
        $links=[];foreach(range(1,216) as $i)$links[]=['authority'=>'Wikipedia','url'=>'https://example.org/wiki/'.str_repeat('x',100).$i,'asserted_by'=>'Wikidata'];
        $projection=implode(';',array_column($links,'url'));
        $supplement=\Mockery::mock(\Yarm\Yarm\Services\GndWikidataSupplement::class);
        $supplement->shouldReceive('supplement')->andReturn(['status'=>'found','fields'=>['xLink'=>$projection],
            'wikipedia_links'=>$links,'provenance'=>['source_url'=>'https://www.wikidata.org/wiki/Special:EntityData/Q1.json']]);
        $lookup=\Mockery::mock(GndPersonLookup::class);$lookup->shouldReceive('lookup')->andReturn($this->lookupFixture());
        $name=Name::create(['name'=>'Synthetic','GND_id'=>'118793527','information'=>'Manual note']);
        $service=new GndPersonEnrichment($lookup,new GndPersonMapper,$supplement);
        $this->assertSame('updated',$service->enrich($name)['status']);$name->refresh();
        $parts=app(\Yarm\Yarm\Services\PersonInformation::class)->split($name->information);
        $this->assertSame('Manual note',$parts['manual']);
        $this->assertSame($links,$parts['gnd']['wikidata_supplement']['wikipedia_links']);
        $this->assertArrayNotHasKey('xLink',$parts['gnd']['wikidata_supplement']['fields']);
        $this->assertStringContainsString($projection,$name->xLink);
        $this->assertLessThanOrEqual(65535,strlen($name->information));
    }
    public function test_size_compaction_references_large_retained_value_without_rewriting_history(): void
    {
        $retained=str_repeat('Existing alias;',1300);$history=rtrim('Manual note '.str_repeat('historical evidence ',2300));
        $lookup=\Mockery::mock(GndPersonLookup::class);$lookup->shouldReceive('lookup')->andReturn($this->lookupFixture());
        $name=Name::create(['name'=>'Synthetic','GND_id'=>'118793527','alternative_names'=>$retained,'information'=>$history]);
        $this->assertSame('updated',(new GndPersonEnrichment($lookup,new GndPersonMapper))->enrich($name)['status']);$name->refresh();
        $parts=app(\Yarm\Yarm\Services\PersonInformation::class)->split($name->information);
        $this->assertSame($retained,$name->alternative_names);$this->assertStringStartsWith($history,$name->information);
        $this->assertSame(hash('sha256',$retained),$parts['gnd']['conflicts']['alternative_names']['retained_reference']['sha256']);
        $this->assertLessThanOrEqual(65535,strlen($name->information));
    }

    public function test_prepared_evidence_can_be_applied_without_repeating_provider_requests(): void
    {
        $lookup=\Mockery::mock(GndPersonLookup::class);
        $lookup->shouldReceive('lookup')->once()->andReturnUsing(function(){
            $this->assertSame(0,DB::transactionLevel());return $this->lookupFixture();
        });
        $name=Name::create(['name'=>'Synthetic','GND_id'=>'118793527','information'=>'Editorial note']);
        $service=new GndPersonEnrichment($lookup,new GndPersonMapper);
        $prepared=$service->prepare($name);
        $this->assertSame('Editorial note',$name->fresh()->information);
        DB::transaction(function()use($service,$name,$prepared){
            $this->assertSame('updated',$service->applyPrepared($name,$prepared)['status']);
        });
        $this->assertStringContainsString('Editorial note',$name->fresh()->information);
        $this->assertSame('1847',(string)$name->fresh()->birth_year);
    }

    public function test_gnd_identifiers_fill_reference_modal_and_keep_provenance_on_repeat(): void
    {
        $fixture=$this->lookupFixture();$fixture['canonical_id']='121392023';
        $fixture['data']['sameAs']=[['id'=>'http://viaf.org/viaf/95712131'],
            ['id'=>'http://www.wikidata.org/entity/Q1933136'],
            ['id'=>'https://isni.org/isni/0000000122380057'],
            ['id'=>'https://orcid.org/0000-0002-1825-0097']];
        $client=\Mockery::mock(GndPersonLookup::class);$client->shouldReceive('lookup')->andReturn($fixture);
        $service=new GndPersonEnrichment($client,new GndPersonMapper);
        $name=Name::create(['name'=>'Davis','first_name'=>'Mike','GND_id'=>'121392023','information'=>'Editorial note']);
        $service->enrich($name);$name->refresh();
        $expected=['VIAF_id'=>'95712131','WIKIDATA_id'=>'Q1933136','ISNI_id'=>'0000000122380057','ORCID_id'=>'0000-0002-1825-0097'];
        // This exercises the authenticated reference editor, not the public
        // person projection, which deliberately excludes editorial fields.
        $editor=(new \App\Models\User)->forceFill(['id'=>999,'enabled'=>'true']);
        $editor->setRelation('roles',collect());
        $this->actingAs($editor);
        $presented=app(\Yarm\Yarm\Http\Controllers\NameController::class)->getName(
            \Illuminate\Http\Request::create('/','GET',['id'=>$name->id,'manual_information'=>1]));
        $parts=app(\Yarm\Yarm\Services\PersonInformation::class)->split($name->information);
        foreach($expected as $field=>$id){
            $this->assertSame($id,$presented->$field);
            $this->assertSame($id,$parts['gnd']['inherited_identifier_fields'][$field]['identifier']);
        }
        $this->assertSame('Editorial note',$presented->information);
        $this->assertStringContainsString('supplied by GND',$presented->person_information_html);
        $this->assertSame('unchanged',$service->enrich($name)['status']);
        $this->assertSame($parts['gnd']['inherited_identifier_fields'],app(\Yarm\Yarm\Services\PersonInformation::class)->split($name->fresh()->information)['gnd']['inherited_identifier_fields']);
    }

    public function test_ambiguous_and_conflicting_identifiers_preserve_current_values_and_dry_run_is_read_only(): void
    {
        $fixture=$this->lookupFixture();
        $fixture['data']['sameAs'][]=['id'=>'https://viaf.org/viaf/123'];
        $fixture['data']['sameAs'][]=['id'=>'https://www.wikidata.org/entity/Q123'];
        $client=\Mockery::mock(GndPersonLookup::class);$client->shouldReceive('lookup')->andReturn($fixture);
        $service=new GndPersonEnrichment($client,new GndPersonMapper);
        $name=Name::create(['name'=>'Keep','GND_id'=>'118793527','WIKIDATA_id'=>'Q456']);
        $before=$name->fresh()->getAttributes();
        $this->assertSame('would_update',$service->enrich($name,true)['status']);
        $this->assertSame($before,$name->fresh()->getAttributes());
        $result=$service->enrich($name);$name->refresh();
        $this->assertNull($name->VIAF_id);
        $this->assertSame('Q456',$name->WIKIDATA_id);
        $this->assertSame('ambiguous_identifier',$result['conflicts']['VIAF_id']['reason']);
        $this->assertArrayHasKey('WIKIDATA_id',$result['conflicts']);
    }

    public function test_gnd_first_result_returns_saved_display_values_and_attributed_ids(): void
    {
        config(['yarm-gnd.enabled'=>true]);
        $this->app->instance(GndPersonEnrichment::class, $this->service());
        $name=Name::create(['name'=>'Prus','GND_id'=>'118793527',
            'nationality'=>'Editorial nationality','xLink'=>'https://example.org/editorial',
            'WIKIDATA_image'=>'https://example.org/portrait.jpg']);
        $result=app(\Yarm\Yarm\Services\NameAuthorityEnrichmentService::class)->enrichName($name);
        $name->refresh();
        $this->assertSame('gnd_id',$result['source']);
        foreach(['alternative_names','xLink','nationality','gender','birth_year','death_year','WIKIDATA_image'] as $field){
            $this->assertNotEmpty($result[$field],$field);
            $this->assertSame($name->$field,$result[$field],$field);
        }
        $this->assertSame('64016160',$result['viaf_id']);
        $this->assertSame('',$result['WIKIDATA_id']);
        $this->assertSame('64016160',$name->VIAF_id);
        $this->assertStringContainsString('64016160',$name->information);
    }
    private function service(): GndPersonEnrichment
    {
        $client=\Mockery::mock(GndPersonLookup::class);$client->shouldReceive('lookup')->andReturn($this->lookupFixture());
        return new GndPersonEnrichment($client,new GndPersonMapper());
    }

    public function test_supplementary_display_data_preserves_existing_values_and_normalizes_legacy_gnd_once(): void
    {
        $lookup=$this->lookupFixture();$lookup['canonical_id']='129016586';$lookup['requested_id']='129016586';
        $lookup['data']['sameAs'][]=['id'=>'https://de.wikipedia.org/wiki/Jan_Konst'];
        $lookup['data']['depiction']=[['id'=>'https://commons.wikimedia.org/wiki/Special:FilePath/Portrait.jpg',
            'creatorName'=>['Photographer'],'license'=>[['name'=>'CC BY 4.0']]]];
        $lookup['data']['geographicAreaCode']=[
            ['id'=>'https://d-nb.info/standards/vocab/gnd/geographic-area-code#XA-DE','label'=>'Deutschland'],
            ['id'=>'https://d-nb.info/standards/vocab/gnd/geographic-area-code#XA-NL','label'=>'Niederlande']];
        $client=\Mockery::mock(GndPersonLookup::class);$client->shouldReceive('lookup')->andReturn($lookup);
        $service=new GndPersonEnrichment($client,new GndPersonMapper);
        $name=Name::create(['name'=>'Konst','GND_id'=>'129016586 https://d-nb.info/gnd/129016586 (DE-101',
            'information'=>'Editorial note','nationality'=>'NL','xLink'=>'https://example.org/editorial']);
        $result=$service->enrich($name);$name->refresh();
        $this->assertSame('updated',$result['status']);
        $this->assertSame('129016586',$name->GND_id);
        $this->assertSame('https://example.org/editorial;https://de.wikipedia.org/wiki/Jan_Konst',$name->xLink);
        $this->assertSame('https://commons.wikimedia.org/wiki/Special:FilePath/Portrait.jpg',$name->WIKIDATA_image);
        $this->assertSame('NL',$name->nationality);
        $this->assertStringStartsWith('Editorial note',$name->information);
        $parts=app(\Yarm\Yarm\Services\PersonInformation::class)->split($name->information);
        $this->assertCount(2,$parts['gnd']['country_associations']);
        $this->assertSame('Photographer',$parts['gnd']['images'][0]['creatorName'][0]);
        $this->assertSame('129016586',$parts['gnd']['identifier_normalization']['normalized']);
        $this->assertSame('unchanged',$service->enrich($name)['status']);

        $other=Name::create(['name'=>'Existing image','GND_id'=>'129016586','WIKIDATA_image'=>'https://example.org/editorial.jpg']);
        $conflict=$service->enrich($other);$other->refresh();
        $this->assertSame('https://example.org/editorial.jpg',$other->WIKIDATA_image);
        $this->assertArrayHasKey('WIKIDATA_image',$conflict['conflicts']);
        $this->assertNull($other->nationality);
        $html=view('yarm::ydbviews.names.inc.information',['parts'=>$parts,'showManual'=>true])->render();
        $this->assertStringContainsString('Country associations',$html);
        $this->assertStringContainsString('Deutschland',$html);
        $this->assertStringContainsString('Photographer',$html);
    }
    public function test_fill_missing_fields_preserve_conflicts_manual_notes_and_viaf_state(): void
    {
        $n=Name::create(['name'=>'Prus','GND_id'=>'118793527','birth_year'=>'1848','information'=>'Manual note'."\n".'[existing VIAF marker]']);
        $s=$this->service();$r=$s->enrich($n);$n->refresh();
        $this->assertSame('updated',$r['status']);$this->assertSame('1848',$n->birth_year);$this->assertSame('1912',$n->death_year);$this->assertSame('b',$n->gender);
        $this->assertNull($n->nationality);$this->assertSame('64016160',$n->VIAF_id);$this->assertNull($n->checked);$this->assertNull($n->auto_success);
        $this->assertStringStartsWith("Manual note\n[existing VIAF marker]",$n->information);
        $this->assertStringContainsString('Schriftsteller',$n->information);$this->assertStringContainsString('Source biography',$n->information);
        $this->assertStringContainsString('inherited',$n->information);$this->assertArrayHasKey('birth_year',$r['conflicts']);
        $this->assertSame('unchanged',$s->enrich($n)['status']);$this->assertSame(1,substr_count($n->fresh()->information,GndPersonEnrichment::START));
    }

    public function test_information_capacity_failure_preserves_all_person_values(): void
    {
        $name=Name::create(['name'=>'Capacity','GND_id'=>'118793527','information'=>str_repeat('x',65500)]);
        $before=$name->fresh()->getAttributes();
        $this->assertSame('information_too_large',$this->service()->enrich($name)['status']);
        $this->assertSame($before,$name->fresh()->getAttributes());
    }

    public function test_wikidata_supplement_keeps_gnd_priority_and_preserves_editorial_fields_without_identity_promotion(): void
    {
        $gnd=$this->lookupFixture();
        $gnd['data']['sameAs'][]=['id'=>'https://www.wikidata.org/entity/Q123'];
        $gnd['data']['sameAs'][]=['id'=>'https://de.wikipedia.org/wiki/Example'];
        $client=\Mockery::mock(GndPersonLookup::class);$client->shouldReceive('lookup')->andReturn($gnd);
        $supplement=\Mockery::mock(\Yarm\Yarm\Services\GndWikidataSupplement::class);
        $supplement->shouldReceive('supplement')->andReturn([
            'status'=>'found','wikidata_id'=>'Q123','linked_by'=>'GND',
            'provenance'=>['provider'=>'Wikidata','retrieved_at'=>'2026-11-23T00:00:00Z'],
            'fields'=>['birth_year'=>'1848','WIKIDATA_image'=>'https://commons.wikimedia.org/wiki/Special:FilePath/Test.jpg',
                'xLink'=>'https://nl.wikipedia.org/wiki/Example'],
            'descriptions'=>[['language'=>'en','text'=>'A supplementary description']],
        ]);
        $service=new GndPersonEnrichment($client,new GndPersonMapper,$supplement);
        $name=Name::create(['name'=>'Example','GND_id'=>'118793527','information'=>'Editorial note',
            'nationality'=>'NL','xLink'=>'https://example.org/editorial']);
        $service->enrich($name);$name->refresh();
        $this->assertSame('1847',$name->birth_year);
        $this->assertSame('https://commons.wikimedia.org/wiki/Special:FilePath/Test.jpg',$name->WIKIDATA_image);
        $this->assertSame('https://example.org/editorial;https://de.wikipedia.org/wiki/Example;https://nl.wikipedia.org/wiki/Example',$name->xLink);
        $this->assertSame('NL',$name->nationality);$this->assertSame('Q123',$name->WIKIDATA_id);$this->assertSame('64016160',$name->VIAF_id);
        $parts=app(\Yarm\Yarm\Services\PersonInformation::class)->split($name->information);
        $this->assertSame('Editorial note',$parts['manual']);
        $this->assertSame(['gnd'=>'1847','wikidata'=>'1848'],$parts['gnd']['wikidata_supplement']['differences_from_gnd']['birth_year']);
        $this->assertSame('unchanged',$service->enrich($name)['status']);
        $this->app->instance(GndPersonEnrichment::class,$service);
        config(['yarm-gnd.enabled'=>true,'yarm-viaf.lookups_enabled'=>false]);
        $shared=app(\Yarm\Yarm\Services\NameAuthorityEnrichmentService::class)->enrichName($name,true);
        $this->assertSame('gnd_id',$shared['source']);
        $this->assertSame('unchanged',$shared['status']);
        $this->assertSame('64016160',$name->fresh()->VIAF_id);
        $html=view('yarm::ydbviews.names.inc.information',['parts'=>$parts,'showManual'=>true])->render();
        $this->assertStringContainsString('Wikidata (linked by GND)',$html);
        $this->assertStringContainsString('A supplementary description',$html);

        $other=Name::create(['name'=>'Keep image','GND_id'=>'118793527','WIKIDATA_image'=>'https://example.org/editorial.jpg']);
        $result=$service->enrich($other);$other->refresh();
        $this->assertSame('https://example.org/editorial.jpg',$other->WIKIDATA_image);
        $this->assertSame('Wikidata',$result['conflicts']['WIKIDATA_image']['source']);
    }

    public function test_optional_wikidata_failure_does_not_undo_gnd_enrichment(): void
    {
        $lookup=\Mockery::mock(GndPersonLookup::class);$lookup->shouldReceive('lookup')->andReturn($this->lookupFixture());
        $supplement=\Mockery::mock(\Yarm\Yarm\Services\GndWikidataSupplement::class);
        $supplement->shouldReceive('supplement')->andReturn(['status'=>'unavailable','fields'=>[]]);
        $name=Name::create(['name'=>'Example','GND_id'=>'118793527']);
        $result=(new GndPersonEnrichment($lookup,new GndPersonMapper,$supplement))->enrich($name);
        $this->assertSame('updated',$result['status']);
        $this->assertSame('1912',$name->fresh()->death_year);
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
