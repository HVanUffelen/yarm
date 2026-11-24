<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Illuminate\Contracts\Cache\Factory;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Services\GndWikidataSupplement;
use Yarm\Yarm\Services\SafeRemoteFetcher;

class GndWikidataSupplementTest extends TestCase
{
    private function claim(mixed $value,string $rank='normal'): array
    {
        return ['rank'=>$rank,'mainsnak'=>['snaktype'=>'value','datavalue'=>['value'=>$value]]];
    }
    private function item(): array
    {
        return ['id'=>'Q50845629','type'=>'item','lastrevid'=>123,'claims'=>[
            'P31'=>[$this->claim(['id'=>'Q5'])], 'P227'=>[$this->claim('129016586')],
            'P18'=>[$this->claim('Jan Konst.jpg')],
            'P569'=>[$this->claim(['time'=>'+1963-01-01T00:00:00Z','precision'=>9])],
            'P21'=>[$this->claim(['id'=>'Q6581097'])],
            'P27'=>[$this->claim(['id'=>'Q55'])], 'P106'=>[$this->claim(['id'=>'Q1622272'])],
        ],'sitelinks'=>['nlwiki'=>['url'=>'https://nl.wikipedia.org/wiki/Jan_Konst']],
            'descriptions'=>['de'=>['value'=>'Literaturwissenschaftler']]];
    }
    private function response(?array $item=null): array
    {
        return ['status'=>200,'headers'=>[],'body'=>json_encode(['entities'=>['Q50845629'=>$item??$this->item()]])];
    }
    private function service(array $responses,array &$urls): GndWikidataSupplement
    {
        config(['cache.default'=>'array']);app(Factory::class)->store()->flush();
        $fetcher=\Mockery::mock(SafeRemoteFetcher::class);
        $fetcher->shouldReceive('get')->andReturnUsing(function($url,$limit,$redirect)use(&$responses,&$urls){
            $urls[]=$url;$this->assertSame(2097152,$limit);$this->assertFalse($redirect);
            if($responses===[])throw new \RuntimeException('Unexpected network lookup');
            $response=array_shift($responses);if($response instanceof \Throwable)throw $response;return $response;
        });
        return new GndWikidataSupplement($fetcher,app(Factory::class));
    }
    private function mapped(): array {return ['links'=>[['authority'=>'Wikidata','identifier'=>'Q50845629']]];}
    private function gnd(): array {return ['canonical_id'=>'129016586'];}

    public function test_exact_id_lookup_is_cached_and_supplies_only_display_and_missing_value_candidates(): void
    {
        $urls=[];$service=$this->service([$this->response()],$urls);$name=new Name;
        $first=$service->supplement($this->gnd(),$this->mapped(),$name);
        $second=$service->supplement($this->gnd(),$this->mapped(),$name);
        $this->assertSame('found',$first['status']);$this->assertSame($first,$second);
        $this->assertSame(['https://www.wikidata.org/wiki/Special:EntityData/Q50845629.json'],$urls);
        $this->assertSame('1963',$first['fields']['birth_year']);
        $this->assertSame('b',$first['fields']['gender']);
        $this->assertSame('https://commons.wikimedia.org/wiki/Special:FilePath/Jan%20Konst.jpg',$first['fields']['WIKIDATA_image']);
        $this->assertSame('https://nl.wikipedia.org/wiki/Jan_Konst',$first['fields']['xLink']);
        foreach(['WIKIDATA_id','VIAF_id','GND_id','nationality'] as $field)$this->assertArrayNotHasKey($field,$first['fields']);
        $this->assertSame('Wikidata',$first['wikipedia_links'][0]['asserted_by']);
        $this->assertSame('GND',$first['linked_by']);
        $this->assertSame('Literaturwissenschaftler',$first['descriptions'][0]['text']);
        $this->assertSame('citizenship',$first['claim_evidence'][0]['kind']);
        $this->assertSame(123,$first['provenance']['revision']);
    }

    public function test_ambiguous_missing_or_conflicting_ids_never_trigger_a_name_search_or_network_request(): void
    {
        $urls=[];$service=$this->service([],$urls);
        $this->assertSame('not_available',$service->supplement($this->gnd(),['links'=>[]],new Name)['status']);
        $mapped=$this->mapped();$mapped['links'][]=['authority'=>'Wikidata','identifier'=>'Q123'];
        $this->assertSame('ambiguous_identifier',$service->supplement($this->gnd(),$mapped,new Name)['status']);
        $this->assertSame('identifier_conflict',$service->supplement($this->gnd(),$this->mapped(),new Name(['WIKIDATA_id'=>'Q123']))['status']);
        $this->assertSame([],$urls);
    }

    public function test_wrong_entity_nonhuman_and_disagreeing_gnd_are_not_used(): void
    {
        foreach(['wrong_id','not_human','gnd_conflict'] as $case){
            $item=$this->item();
            if($case==='wrong_id')$item['id']='Q123';
            if($case==='not_human')$item['claims']['P31']=[$this->claim(['id'=>'Q43229'])];
            if($case==='gnd_conflict')$item['claims']['P227']=[$this->claim('118540645')];
            $urls=[];$r=$this->service([$this->response($item)],$urls)->supplement($this->gnd(),$this->mapped(),new Name);
            $this->assertSame(['wrong_id'=>'unavailable','not_human'=>'not_human','gnd_conflict'=>'gnd_identity_conflict'][$case],$r['status']);
            $this->assertSame([],$r['fields']);
        }
    }

    public function test_deprecated_conflicting_and_imprecise_claims_do_not_supply_guessed_values(): void
    {
        $item=$this->item();
        $item['claims']['P18']=[$this->claim('One.jpg'),$this->claim('Two.jpg')];
        $item['claims']['P569']=[$this->claim(['time'=>'+1900-01-01T00:00:00Z','precision'=>8])];
        $item['claims']['P570']=[$this->claim(['time'=>'+2000-01-01T00:00:00Z','precision'=>9],'deprecated')];
        $item['claims']['P21']=[$this->claim(['id'=>'Q6581097']),$this->claim(['id'=>'Q6581072'])];
        $urls=[];$r=$this->service([$this->response($item)],$urls)->supplement($this->gnd(),$this->mapped(),new Name);
        foreach(['WIKIDATA_image','birth_year','death_year','gender'] as $field)$this->assertArrayNotHasKey($field,$r['fields']);
        $this->assertCount(2,$r['images']);
    }

    public function test_failed_refresh_preserves_cached_success_and_provider_pause_is_shared(): void
    {
        $urls=[];$service=$this->service([$this->response(),['status'=>429,'headers'=>['retry-after'=>'120'],'body'=>'']],$urls);
        $first=$service->supplement($this->gnd(),$this->mapped(),new Name);
        $this->assertSame($first,$service->supplement($this->gnd(),$this->mapped(),new Name,true));
        $this->assertSame($first,$service->supplement($this->gnd(),$this->mapped(),new Name,true));
        $this->assertCount(2,$urls);
        $this->assertGreaterThanOrEqual(time()+115,app(Factory::class)->store()->get('yarm:gnd-wikidata:pause-until'));
    }

    public function test_initial_provider_pause_and_errors_are_bounded_and_cached(): void
    {
        $urls=[];$service=$this->service([['status'=>503,'headers'=>['retry-after'=>'120'],'body'=>'']],$urls);
        $first=$service->supplement($this->gnd(),$this->mapped(),new Name);
        $this->assertSame('deferred',$first['status']);
        $this->assertSame('deferred',$service->supplement($this->gnd(),$this->mapped(),new Name,true)['status']);
        $this->assertCount(1,$urls);
        $urls=[];$service=$this->service([new \RuntimeException('transport failure')],$urls);
        $this->assertSame('unavailable',$service->supplement($this->gnd(),$this->mapped(),new Name)['status']);
        $this->assertSame('unavailable',$service->supplement($this->gnd(),$this->mapped(),new Name)['status']);
        $this->assertCount(1,$urls);
    }
}
