<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Services\{NameAuthorityEnrichmentService,NameAuthorityIdentifierRegistry};

class PersonAuthorityResolutionOrderTest extends TestCase
{
    public function test_viaf_identifier_resolution_precedes_exact_wikidata_and_errors_stop_fallback(): void
    {
        $previous=DB::getDefaultConnection();config(['database.connections.authority_order'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''],
            'yarm-gnd.enabled'=>false,'yarm-viaf.enabled'=>false,'yarm-viaf.lookups_enabled'=>true]);DB::setDefaultConnection('authority_order');
        try{
            DB::getSchemaBuilder()->create('names',function($t){$t->id();foreach(['name','first_name','VIAF_id','GND_id','WIKIDATA_id','ISNI_id','ORCID_id','information'] as $f)$t->text($f)->nullable();$t->timestamps();});
            DB::table('names')->insert(['id'=>1,'name'=>'Synthetic','GND_id'=>'118793527','WIKIDATA_id'=>'Q42']);
            $registry=new NameAuthorityIdentifierRegistry;$registry->register('GND_id','DNB','DNB|');
            $service=new class($registry) extends NameAuthorityEnrichmentService {
                public array $calls=[];public string $mode='unresolved';
                protected function findViafFromSourceId(string $source,string $identifier): array {$this->calls[]='viaf';return ['status'=>$this->mode,'viaf_id'=>'777'];}
                protected function findViafFromNameMatchingIdentifier(array $row,string $identifierField): array {$this->calls[]='viaf_verified';return ['status'=>$this->mode];}
                protected function getIdentifiersFromViaf(string $id): array {$this->calls[]='viaf_cluster';return ['VIAF_id'=>$id];}
                protected function getIdentifiersFromWikidata(string $id): array {$this->calls[]='wikidata';return [];}
                protected function getExternalIdentifiersFromWikidata(string $id): array {$this->calls[]='wikidata_ids';return [];}
                protected function storeMatch(array $row,array $identifiers,string $source,bool $dryRun,?string $note=null): array {return ['status'=>'would_update','source'=>$source];}
            };
            $service->enrichName(Name::find(1),false,true);$this->assertSame(['viaf','viaf_verified','wikidata','wikidata_ids'],$service->calls);
            $service->calls=[];$service->mode='matched';$service->enrichName(Name::find(1),false,true);
            $this->assertSame(['viaf','viaf_cluster'],$service->calls);
            $service->calls=[];$service->mode='error';$result=$service->enrichName(Name::find(1),false,true);
            $this->assertNotContains('wikidata',$service->calls);$this->assertSame('error',$result['status']);
            config(['yarm-gnd.enabled'=>true]);$service->calls=[];
            $gnd=\Mockery::mock(\Yarm\Yarm\Services\GndPersonEnrichment::class);
            $gnd->shouldReceive('enrich')->once()->andReturn(['status'=>'unavailable','retry_at'=>null]);
            $this->app->instance(\Yarm\Yarm\Services\GndPersonEnrichment::class,$gnd);
            $result=$service->enrichName(Name::find(1),false,true);
            $this->assertSame('deferred',$result['status']);$this->assertSame([],$service->calls);
        }finally{DB::setDefaultConnection($previous);DB::purge('authority_order');}
    }
}
