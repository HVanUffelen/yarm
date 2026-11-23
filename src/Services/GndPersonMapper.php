<?php

namespace Yarm\Yarm\Services;

/** Pure mapping: linked identifiers remain attributed evidence until LOD integration. */
class GndPersonMapper
{
    public function map(array $lookup): array
    {
        if (($lookup['status'] ?? '') !== 'found') return ['fields'=>[], 'links'=>[], 'occupations'=>[], 'biography'=>[], 'country_associations'=>[], 'images'=>[]];
        $data=$lookup['data']; $fields=[]; $links=[];
        foreach (['dateOfBirth'=>'birth_year','dateOfDeath'=>'death_year'] as $source=>$target) {
            $values=(array) ($data[$source] ?? []);
            if (count($values)===1 && is_string($values[0]) && preg_match('/^(\d{4})(?:-\d{2}-\d{2})?$/D', $values[0], $m)) $fields[$target]=$m[1];
        }
        $genders=[];
        foreach ((array) ($data['gender'] ?? []) as $gender) {
            $id=is_array($gender)?($gender['id'] ?? ''):'';
            foreach (['male'=>'b','female'=>'a'] as $suffix=>$value) if ($id==='https://d-nb.info/standards/vocab/gnd/gender#'.$suffix || $id==='http://d-nb.info/standards/vocab/gnd/gender#'.$suffix) $genders[]=$value;
        }
        $genders=array_values(array_unique($genders)); if (count($genders)===1) $fields['gender']=$genders[0];
        $variants=array_values(array_unique(array_filter((array) ($data['variantName'] ?? []), 'is_string')));
        if ($variants!==[]) $fields['alternative_names']=implode(';', $variants);
        foreach ((array) ($data['sameAs'] ?? []) as $link) {
            $uri=is_array($link)?($link['id'] ?? ''):$link;
            if (!is_string($uri)) continue;
            foreach (['VIAF'=>'~^https?://(?:www\.)?viaf\.org/viaf/([1-9][0-9]*)/?$~D',
                'Wikidata'=>'~^https?://www\.wikidata\.org/entity/(Q[1-9][0-9]*)$~D',
                'ISNI'=>'~^https?://(?:www\.)?isni\.org/isni/([0-9]{15}[0-9X])$~D',
                'ORCID'=>'~^https?://orcid\.org/([0-9]{4}-[0-9]{4}-[0-9]{4}-[0-9]{3}[0-9X])$~D'] as $authority=>$pattern) {
                if (preg_match($pattern, $uri, $m)) $links[$authority.'|'.$m[1]]=['authority'=>$authority,'identifier'=>$m[1],'uri'=>$uri,'asserted_by'=>'GND','verification'=>'inherited'];
            }
            if (self::safeUrl($uri) && preg_match('~^https?://([a-z]{2,3}(?:-[a-z0-9]+)*)\.wikipedia\.org/wiki/([^?#;]+)$~D', $uri, $m)) {
                $url=preg_replace('~^http:~','https:',$uri);
                $links['Wikipedia|'.$url]=['authority'=>'Wikipedia','identifier'=>rawurldecode($m[2]),'language'=>$m[1],
                    'uri'=>$url,'asserted_by'=>'GND','verification'=>'inherited'];
            }
        }
        $wikipedia=array_column(array_filter($links,fn($link)=>$link['authority']==='Wikipedia'),'uri');
        if ($wikipedia!==[]) $fields['xLink']=implode(';',$wikipedia);
        $countries=[];
        foreach ((array)($data['geographicAreaCode']??[]) as $country) {
            if (!is_array($country) || !is_string($country['id']??null)
                || !preg_match('~^https?://d-nb\.info/standards/vocab/gnd/geographic-area-code#([A-Z0-9-]+)$~D',$country['id'],$match)) continue;
            $countries[$match[1]]=['code'=>$match[1],'label'=>is_string($country['label']??null)?$country['label']:$match[1],
                'uri'=>$country['id'],'asserted_by'=>'GND','meaning'=>'geographic_association'];
        }
        // GND geographic association is not a citizenship/nationality assertion.
        $images=[];
        foreach ((array)($data['depiction']??[]) as $image) {
            if (!is_array($image) || !is_string($image['id']??null) || !self::safeUrl($image['id'])
                || !preg_match('~^https?://commons\.wikimedia\.org/wiki/Special:FilePath/[^?#]+$~D',$image['id'])) continue;
            $url=preg_replace('~^http:~','https:',$image['id']);
            $row=['uri'=>$url,'asserted_by'=>'GND'];
            if (is_string($image['publisher']??null)) $row['publisher']=$image['publisher'];
            foreach (['creatorName','creditText'] as $key) {
                if (isset($image[$key])) $row[$key]=array_values(array_filter((array)$image[$key],'is_string'));
            }
            if (is_bool($image['copyrighted']??null)) $row['copyrighted']=$image['copyrighted'];
            $row['license']=[];
            foreach ((array)($image['license']??[]) as $license) {
                if (!is_array($license)) continue;
                $entry=[];
                foreach (['id','name','abbr'] as $key) if (is_string($license[$key]??null)) $entry[$key]=$license[$key];
                if (is_bool($license['attributionRequired']??null)) $entry['attributionRequired']=$license['attributionRequired'];
                if ($entry!==[]) $row['license'][]=$entry;
            }
            if (is_string($image['url']??null) && self::safeUrl($image['url'])
                && preg_match('~^https?://commons\.wikimedia\.org/wiki/File:[^\s]+$~D',$image['url'])) $row['source_page']=$image['url'];
            $images[$url]=$row;
        }
        if (count($images)===1 && mb_strlen(array_key_first($images))<=200) $fields['WIKIDATA_image']=array_key_first($images);
        $occupations=[];
        foreach ((array) ($data['professionOrOccupation'] ?? []) as $occupation) if (is_array($occupation) && is_string($occupation['label'] ?? null)) {
            $occupations[]=['label'=>$occupation['label'],'uri'=>is_string($occupation['id'] ?? null)?$occupation['id']:null];
        }
        return ['fields'=>$fields, 'links'=>array_values($links), 'occupations'=>$occupations,
            'biography'=>array_values(array_filter((array) ($data['biographicalOrHistoricalInformation'] ?? []), 'is_string')),
            'country_associations'=>array_values($countries),'images'=>array_values($images)];
    }

    private static function safeUrl(string $url): bool
    {
        return filter_var($url,FILTER_VALIDATE_URL)!==false && !preg_match('/[\x00-\x20\x7f]/',$url)
            && !preg_match('/[\x00-\x1f\x7f]/',rawurldecode($url))
            && !isset(parse_url($url)['user']) && !isset(parse_url($url)['pass']);
    }
}
