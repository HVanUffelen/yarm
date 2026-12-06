<?php

namespace Yarm\Yarm\Services;

use Illuminate\Contracts\Cache\Factory;
use Yarm\Yarm\Models\Name;

/** One bounded, cached lookup of the exact Wikidata item supplied by GND. */
class GndWikidataSupplement
{
    public function __construct(private SafeRemoteFetcher $fetcher, private Factory $cache) {}

    public function supplement(array $gnd, array $mapped, Name $name, bool $refresh=false): array
    {
        $ids=[];
        foreach ($mapped['links']??[] as $link) {
            if (($link['authority']??'')==='Wikidata' && preg_match('/^Q[1-9][0-9]*$/D',$link['identifier']??'')) $ids[$link['identifier']]=true;
        }
        if ($ids===[]) return ['status'=>'not_available','fields'=>[]];
        if (count($ids)!==1) return ['status'=>'ambiguous_identifier','fields'=>[]];
        $id=array_key_first($ids);
        if (trim((string)$name->WIKIDATA_id)!=='' && trim((string)$name->WIKIDATA_id)!==$id) {
            return ['status'=>'identifier_conflict','wikidata_id'=>$id,'fields'=>[]];
        }
        $lookup=$this->lookup($id,$refresh);
        $base=['status'=>$lookup['status'],'wikidata_id'=>$id,'linked_by'=>'GND','fields'=>[],
            'provenance'=>$lookup['provenance']??[], 'retry_at'=>$lookup['retry_at']??null];
        if ($lookup['status']!=='found') return $base;
        $item=$lookup['data'];$claims=$item['claims']??[];
        $gndIds=$this->values($claims,'P227');
        $gndIds=array_values(array_filter(array_map(fn($v)=>is_string($v)?GndIdentifier::normalize($v):null,$gndIds)));
        if ($gndIds!==[] && !in_array($gnd['canonical_id'],$gndIds,true)) return array_replace($base,['status'=>'gnd_identity_conflict']);

        $fields=[];
        foreach (['P569'=>'birth_year','P570'=>'death_year'] as $property=>$field) {
            $years=[];
            foreach ($this->values($claims,$property) as $date) {
                if (is_array($date) && ($date['precision']??0)>=9 && preg_match('/^\+(\d{4})-/',(string)($date['time']??''),$match)) $years[$match[1]]=true;
            }
            if (count($years)===1) $fields[$field]=(string)array_key_first($years);
        }
        $genders=[];
        foreach ($this->values($claims,'P21') as $value) {
            if(!is_array($value))continue;
            $code=['Q6581097'=>'b','Q6581072'=>'a'][$value['id']??'']??null;
            if ($code!==null) $genders[$code]=true;
        }
        if(count($genders)===1)$fields['gender']=array_key_first($genders);

        $links=[];
        foreach ((array)($item['sitelinks']??[]) as $site) {
            if (!is_array($site) || !is_string($site['url']??null)) continue;
            $links[]=['id'=>$site['url']];
        }
        $depictions=[];
        foreach ($this->values($claims,'P18') as $file) {
            if (!is_string($file) || trim($file)==='' || preg_match('/[\x00-\x1f\x7f]/',$file)) continue;
            $depictions[]=['id'=>'https://commons.wikimedia.org/wiki/Special:FilePath/'.rawurlencode($file),
                'url'=>'https://commons.wikimedia.org/wiki/File:'.rawurlencode($file)];
        }
        $display=(new GndPersonMapper)->map(['status'=>'found','data'=>['sameAs'=>$links,'depiction'=>$depictions]]);
        $fields=array_replace($fields,$display['fields']);
        foreach ($display['links'] as &$link) {$link['asserted_by']='Wikidata';$link['linked_by']='GND';} unset($link);
        foreach ($display['images'] as &$image) {$image['asserted_by']='Wikidata';$image['linked_by']='GND';} unset($image);
        $descriptions=[];
        foreach (['de','nl','en'] as $language) {
            $description=$item['descriptions'][$language]['value']??null;
            if(is_string($description)&&trim($description)!=='')$descriptions[]=['language'=>$language,'text'=>$description];
        }
        $evidence=[];
        foreach (['P27'=>'citizenship','P106'=>'occupation'] as $property=>$kind) {
            foreach ($this->values($claims,$property) as $value) {
                if(is_array($value)&&preg_match('/^Q[1-9][0-9]*$/D',$value['id']??''))$evidence[]=['kind'=>$kind,'property'=>$property,'uri'=>'https://www.wikidata.org/entity/'.$value['id']];
            }
        }
        return array_replace($base,['fields'=>$fields,'wikipedia_links'=>$display['links'],'images'=>$display['images'],
            'descriptions'=>$descriptions,'claim_evidence'=>$evidence]);
    }

    private function values(array $claims,string $property): array
    {
        $ranks=['preferred'=>[],'normal'=>[]];
        foreach ((array)($claims[$property]??[]) as $claim) {
            if(!is_array($claim))continue;
            $rank=$claim['rank']??'normal';$snak=$claim['mainsnak']??[];
            if(!isset($ranks[$rank]) || ($snak['snaktype']??'')!=='value' || !array_key_exists('value',$snak['datavalue']??[]))continue;
            $ranks[$rank][]=$snak['datavalue']['value'];
        }
        return $ranks['preferred']?:$ranks['normal'];
    }

    private function lookup(string $id,bool $refresh): array
    {
        $key='yarm:gnd-wikidata:v1:'.$id;$store=$this->cache->store();$cached=null;
        try {$cached=$store->get($key);}catch(\Throwable){}
        if(!$refresh && is_array($cached))return $cached;
        $url='https://www.wikidata.org/wiki/Special:EntityData/'.$id.'.json';
        $provenance=['provider'=>'Wikidata','source_url'=>$url,'retrieved_at'=>gmdate('c')];
        $failure=['status'=>'unavailable','provenance'=>$provenance];
        try {
            $pause=(int)$store->get('yarm:gnd-wikidata:pause-until',0);
            if($pause>time())return is_array($cached)&&($cached['status']??null)==='found'?$cached:['status'=>'deferred','retry_at'=>$pause,'provenance'=>$provenance];
            if(app()->bound(\Yarm\Yarm\Contracts\WikidataRequestGate::class)) {
                $gate=app(\Yarm\Yarm\Contracts\WikidataRequestGate::class);$gate->clearDeferral();
                try{$response=$gate->request(fn()=>$this->fetcher->get($url,2*1024*1024,false));}
                catch(\Throwable $error){
                    if($at=$gate->retryAt())return is_array($cached)&&($cached['status']??null)==='found'?$cached:['status'=>'deferred','retry_at'=>$at,'provenance'=>$provenance];
                    throw $error;
                }
            }else $response=$this->fetcher->get($url,2*1024*1024,false);
            if(in_array($response['status'],[403,429,503],true)){
                $retry=$response['headers']['retry-after']??null;
                $until=time()+60;
                if(is_string($retry)&&ctype_digit(trim($retry)))$until=max($until,time()+(int)trim($retry));
                elseif(is_string($retry)&&($date=strtotime($retry))!==false)$until=max($until,$date);
                $store->put('yarm:gnd-wikidata:pause-until',$until,max(60,$until-time()));
                return is_array($cached)&&($cached['status']??null)==='found'?$cached:['status'=>'deferred','retry_at'=>$until,'provenance'=>$provenance];
            }
            if($response['status']!==200)throw new \RuntimeException('Wikidata response unavailable.');
            $json=json_decode($response['body'],true,64,JSON_THROW_ON_ERROR);
            $item=$json['entities'][$id]??null;
            if(!is_array($item)||($item['id']??null)!==$id||($item['type']??null)!=='item')throw new \RuntimeException('Invalid Wikidata item.');
            $human=false;
            foreach($this->values($item['claims']??[],'P31') as $value)if(is_array($value)&&($value['id']??null)==='Q5')$human=true;
            if(!$human){$failure['status']='not_human';throw new \RuntimeException('Not a human item.');}
            $provenance['sha256']=hash('sha256',$response['body']);
            $provenance['revision']=$item['lastrevid']??null;
            $result=['status'=>'found','data'=>$item,'provenance'=>$provenance];
            try{$store->put($key,$result,7*86400);}catch(\Throwable){}
            return $result;
        } catch(\Throwable) {
            // A failed optional supplement must never discard successful GND work
            // or overwrite an earlier successful cached Wikidata response.
            if(is_array($cached)&&($cached['status']??null)==='found')return $cached;
            try{$store->put($key,$failure,300);}catch(\Throwable){}
            return $failure;
        }
    }
}
