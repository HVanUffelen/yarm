<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Contracts\Cache\Factory;
use Tests\TestCase;
use Yarm\Yarm\Services\GndPersonLookup;
use Yarm\Yarm\Services\SafeRemoteFetcher;

class GndPersonLookupTest extends TestCase
{
    private function service(array $responses, array &$urls): GndPersonLookup
    {
        config(['cache.default'=>'array','yarm-gnd.throttle_enabled'=>false]);
        app(Factory::class)->store()->flush();
        $fetcher=\Mockery::mock(SafeRemoteFetcher::class);
        $fetcher->shouldReceive('get')->andReturnUsing(function ($url,$limit,$redirect) use (&$responses,&$urls) {
            $urls[]=$url;
            $this->assertSame(2097152,$limit); $this->assertFalse($redirect);
            if ($responses===[]) throw new \RuntimeException('Unexpected request');
            $response=array_shift($responses);
            if ($response instanceof \Throwable) throw $response;
            return $response;
        });
        return new GndPersonLookup($fetcher, app(Factory::class));
    }

    private function person(string $id='118793527'): array
    {
        return ['status'=>200,'headers'=>[],'body'=>json_encode(['gndIdentifier'=>$id,
            'id'=>'https://d-nb.info/gnd/'.$id,'type'=>['DifferentiatedPerson'],'preferredName'=>'Example'])];
    }

    public function test_cache_and_refresh_preserve_provenance_and_never_use_viaf(): void
    {
        $urls=[];$s=$this->service([$this->person(),$this->person()],$urls);
        $first=$s->lookup('(DE-588)118793527');$cached=$s->lookup('https://d-nb.info/gnd/118793527');
        $this->assertSame('found',$first['status']);$this->assertSame('cache',$cached['retrieval']);
        $this->assertSame($first['provenance'],$cached['provenance']);$this->assertCount(1,$urls);
        $this->assertSame('api',$s->lookup('118793527',true)['retrieval']);$this->assertCount(2,$urls);
    }

    public function test_invalid_ids_and_untrusted_redirects_never_trigger_arbitrary_requests(): void
    {
        $urls=[];$s=$this->service([['status'=>302,'headers'=>['location'=>'https://example.org/secret'],'body'=>'']],$urls);
        $this->assertSame('invalid_identifier',$s->lookup('../bad')['status']);$this->assertCount(0,$urls);
        $this->assertSame('invalid_response',$s->lookup('118793527')['status']);$this->assertCount(1,$urls);
    }

    public function test_royal_person_is_not_rejected_as_a_non_person_or_hidden_by_old_negative_cache(): void
    {
        $body=$this->person('118593846');$data=json_decode($body['body'],true);
        $data['type']=['AuthorityResource','RoyalOrMemberOfARoyalHouse','Person'];
        $body['body']=json_encode($data);
        $urls=[];$service=$this->service([$body],$urls);
        app(Factory::class)->store()->put('yarm:gnd-person:v1:118593846',['status'=>'not_person'],3600);
        $this->assertSame('found',$service->lookup('118593846')['status']);
        $this->assertSame('found',$service->lookup('118593846')['status']);
        $this->assertCount(1,$urls);
    }

    public function test_missing_records_are_cached_but_transport_failures_do_not_poison_good_data(): void
    {
        $urls=[];$s=$this->service([['status'=>404,'headers'=>[],'body'=>'']],$urls);
        $this->assertSame('not_found',$s->lookup('118793527')['status']);
        $this->assertSame('cache',$s->lookup('118793527')['retrieval']);$this->assertCount(1,$urls);
        $urls=[];$s=$this->service([$this->person(),new \RuntimeException('timeout')],$urls);
        $s->lookup('118793527');$this->assertSame('unavailable',$s->lookup('118793527',true)['status']);
        $this->assertSame('found',$s->lookup('118793527')['status']);$this->assertCount(2,$urls);
    }

    public function test_identity_person_type_and_redirect_chain_are_validated(): void
    {
        $urls=[];$s=$this->service([$this->person('118540238')],$urls);
        $this->assertSame('invalid_response',$s->lookup('118793527')['status']);
        $body=$this->person();$data=json_decode($body['body'],true);$data['type']=['CorporateBody'];$body['body']=json_encode($data);
        $urls=[];$s=$this->service([$body],$urls);$this->assertSame('not_person',$s->lookup('118793527')['status']);
        $urls=[];$s=$this->service([['status'=>301,'headers'=>['location'=>'/gnd/118540238.json'],'body'=>''],$this->person('118540238')],$urls);
        $result=$s->lookup('118793527');$this->assertSame('found',$result['status']);
        $this->assertSame('118793527',$result['requested_id']);$this->assertSame('118540238',$result['canonical_id']);
        $this->assertCount(1,$result['provenance']['redirects']);
    }

    public function test_rate_limit_response_defers_other_uncached_ids_without_network(): void
    {
        $urls=[];$s=$this->service([['status'=>429,'headers'=>['retry-after'=>'120'],'body'=>'']],$urls);
        $path=sys_get_temp_dir().'/gnd-http-throttle-'.bin2hex(random_bytes(8));
        config(['yarm-gnd.throttle_enabled'=>true,'yarm-gnd.ledger'=>$path]);
        try {
            $first=$s->lookup('118793527');$second=$s->lookup('118540238');
            $this->assertSame('unavailable',$first['status']);$this->assertSame('deferred',$second['status']);
            $this->assertSame($first['retry_at'],$second['retry_at']);$this->assertCount(1,$urls);
        } finally {foreach(glob($path.'*') as $file) unlink($file);}
    }
}
