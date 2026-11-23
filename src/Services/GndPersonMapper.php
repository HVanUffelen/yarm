<?php

namespace Yarm\Yarm\Services;

/** Pure mapping: linked identifiers remain attributed evidence until LOD integration. */
class GndPersonMapper
{
    public function map(array $lookup): array
    {
        if (($lookup['status'] ?? '') !== 'found') return ['fields'=>[], 'links'=>[], 'occupations'=>[], 'biography'=>[]];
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
        }
        $occupations=[];
        foreach ((array) ($data['professionOrOccupation'] ?? []) as $occupation) if (is_array($occupation) && is_string($occupation['label'] ?? null)) {
            $occupations[]=['label'=>$occupation['label'],'uri'=>is_string($occupation['id'] ?? null)?$occupation['id']:null];
        }
        return ['fields'=>$fields, 'links'=>array_values($links), 'occupations'=>$occupations,
            'biography'=>array_values(array_filter((array) ($data['biographicalOrHistoricalInformation'] ?? []), 'is_string'))];
    }
}
