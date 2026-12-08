<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Models\Name;

/** Explicit service; importer routing is enabled only after LOD provenance support. */
class GndPersonEnrichment
{
    public const START='[YARM_GND_PERSON_START]';
    public const END='[YARM_GND_PERSON_END]';

    public function __construct(private GndPersonLookup $lookup, private GndPersonMapper $mapper, private ?GndWikidataSupplement $wikidata=null) {}

    public function enrich(Name $name, bool $dryRun=false, bool $refresh=false): array
    {
        return $this->applyPrepared($name, $this->prepare($name, $refresh), $dryRun);
    }

    /** Fetch provider evidence without retaining a database transaction. */
    public function prepare(Name $name, bool $refresh=false): array
    {
        $identifier=trim((string) $name->GND_id);
        if (!$name->exists || $identifier==='') return ['status'=>'not_applicable'];
        $lookup=$this->lookup->lookup($identifier, $refresh);
        if ($lookup['status']!=='found') return ['status'=>$lookup['status'], 'provenance'=>$lookup['provenance'], 'retry_at'=>$lookup['retry_at']??null];
        $mapped=$this->mapper->map($lookup);
        $primaryFields=$mapped['fields'];
        $wikidataIdentifier=trim((string)$name->WIKIDATA_id);
        try {$supplement=($this->wikidata??app(GndWikidataSupplement::class))->supplement($lookup,$mapped,$name,$refresh);}
        catch(\Throwable){$supplement=['status'=>'unavailable','fields'=>[]];}
        if(($supplement['status']??null)==='found'){
            foreach($supplement['fields'] as $field=>$value){
                if(isset($primaryFields[$field])&&$primaryFields[$field]!==$value&&$field!=='xLink'){
                    $supplement['differences_from_gnd'][$field]=['gnd'=>$primaryFields[$field],'wikidata'=>$value];
                }
            }
            $mapped['fields']=$primaryFields+($supplement['fields']??[]);
            if(!empty($primaryFields['xLink'])&&!empty($supplement['fields']['xLink'])){
                $mapped['fields']['xLink']=implode(';',array_unique([...explode(';',$primaryFields['xLink']),...explode(';',$supplement['fields']['xLink'])]));
            }
        }
        return compact('identifier','lookup','mapped','supplement','primaryFields','wikidataIdentifier') + ['status'=>'prepared'];
    }

    /** Apply previously fetched evidence; callers may include this in a task receipt transaction. */
    public function applyPrepared(Name $name, array $prepared, bool $dryRun=false): array
    {
        if (($prepared['status']??null)!=='prepared') return $prepared;
        $identifier=$prepared['identifier'];$lookup=$prepared['lookup'];$mapped=$prepared['mapped'];
        $supplement=$prepared['supplement'];$primaryFields=$prepared['primaryFields'];
        $wikidataIdentifier=$prepared['wikidataIdentifier'];
        return DB::transaction(function () use ($name,$identifier,$lookup,$mapped,$dryRun,$supplement,$primaryFields,$wikidataIdentifier) {
            $current=Name::whereKey($name->id)->lockForUpdate()->firstOrFail();
            if (trim((string) $current->GND_id)!==$identifier || trim((string)$current->WIKIDATA_id)!==$wikidataIdentifier) return ['status'=>'identity_changed'];
            $updates=[]; $conflicts=[];
            $normalized=GndIdentifier::normalize($identifier);
            if ($normalized!==null && $identifier!==$normalized && $lookup['canonical_id']===$normalized) $updates['GND_id']=$normalized;
            foreach ($mapped['fields'] as $field=>$value) {
                $existing=trim((string) $current->$field);
                if ($existing===$value) continue;
                if ($field==='xLink') {
                    $existingLinks=array_values(array_filter(array_map('trim',explode(';',$existing))));
                    $missing=array_diff(explode(';',$value),$existingLinks);
                    if ($missing!==[]) $updates[$field]=implode(';',[...$existingLinks,...$missing]);
                    continue;
                }
                if ($existing==='') $updates[$field]=$value;
                elseif(array_key_exists($field,$primaryFields)) $conflicts[$field]=['retained'=>$existing,'gnd'=>$value];
                else $conflicts[$field]=['retained'=>$existing,'wikidata'=>$value,'source'=>'Wikidata'];
            }
            $oldParts=app(PersonInformation::class)->split($current->information);
            if (!$oldParts['editable']) return ['status'=>'invalid_note_block'];
            $inherited=app(GndInheritedIdentifiers::class)->plan($current,$mapped['links'],
                $oldParts['gnd']['inherited_identifier_fields']??[],
                !in_array($supplement['status']??'', ['gnd_identity_conflict','identifier_conflict'],true));
            $updates += $inherited['updates'];
            $conflicts += $inherited['conflicts'];
            $payload=['version'=>1,'requested_gnd'=>$lookup['requested_id']??$normalized??$identifier,'canonical_gnd'=>$lookup['canonical_id'],
                'provenance'=>$lookup['provenance'],'occupations'=>$mapped['occupations'],
                'biography'=>$mapped['biography'],'inherited_links'=>$mapped['links'], 'conflicts'=>$conflicts,
                'inherited_identifier_fields'=>$inherited['provenance'],
                'country_associations'=>$mapped['country_associations']??[], 'images'=>$mapped['images']??[],
                'wikidata_supplement'=>$supplement];
            // The semicolon display projection repeats the complete attributed
            // link collection below. Keep evidence, not this redundant copy.
            if (!empty($supplement['wikipedia_links'])) unset($payload['wikidata_supplement']['fields']['xLink']);
            // Retain normalization evidence across repeated enrichment.
            if (isset($updates['GND_id'])) $payload['identifier_normalization']=['original'=>$identifier,'normalized'=>$updates['GND_id']];
            elseif (isset($oldParts['gnd']['identifier_normalization'])) $payload['identifier_normalization']=$oldParts['gnd']['identifier_normalization'];
            $block=self::START."\n".json_encode($payload, JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)."\n".self::END;
            $information=(string) $current->information;
            $pattern='/'.preg_quote(self::START,'/').'.*?'.preg_quote(self::END,'/').'/su';
            // Refuse malformed boundaries instead of consuming manual notes.
            if (substr_count($information,self::START)!==substr_count($information,self::END)
                || substr_count($information,self::START)>1) return ['status'=>'invalid_note_block'];
            $updated=preg_match($pattern,$information)
                ? preg_replace_callback($pattern, static fn()=>$block, $information)
                : ($information===''?'':rtrim($information)."\n").$block;
            if (strlen($updated)>65535) {
                // Large retained values already live in the unchanged person
                // field. Reference that exact value instead of copying it again.
                foreach ($payload['conflicts'] as $field=>&$conflict) {
                    if (isset($conflict['retained']) && is_string($conflict['retained']) && strlen($conflict['retained'])>2048
                        && $conflict['retained']===trim((string)$current->$field)) {
                        $conflict['retained_reference']=['person_id'=>$current->id,'field'=>$field,
                            'sha256'=>hash('sha256',$conflict['retained']),'bytes'=>strlen($conflict['retained'])];
                        unset($conflict['retained']);
                    }
                }
                unset($conflict);
                $block=self::START."\n".json_encode($payload, JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)."\n".self::END;
                $updated=preg_match($pattern,$information)?preg_replace_callback($pattern,static fn()=>$block,$information):($information===''?'':rtrim($information)."\n").$block;
            }
            if (strlen($updated)>65535) {
                // Preserve all source evidence and the existing manual/history
                // text. Readers expand the bounded, checksum-protected payload.
                $payload=GndPersonEvidence::compact($payload);
                $block=self::START."\n".json_encode($payload, JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)."\n".self::END;
                $updated=preg_match($pattern,$information)?preg_replace_callback($pattern,static fn()=>$block,$information):($information===''?'':rtrim($information)."\n").$block;
            }
            if (strlen($updated)>65535 || (isset($updates['xLink']) && strlen($updates['xLink'])>65535)) {
                return ['status'=>'information_too_large'];
            }
            if ($updated!==$information) $updates['information']=$updated;
            if (!$dryRun && $updates!==[]) {$current->fill($updates);$current->save();}
            return ['status'=>$dryRun?'would_update':($updates===[]?'unchanged':'updated'),
                'fields'=>array_keys($updates),'conflicts'=>$conflicts,'inherited_links'=>$mapped['links']];
        });
    }
}
