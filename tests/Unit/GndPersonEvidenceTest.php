<?php
namespace Yarm\Yarm\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Services\GndPersonEvidence;

class GndPersonEvidenceTest extends TestCase
{
    public function test_round_trip_retains_unicode_source_evidence(): void
    {
        $payload=['version'=>1,'wikidata_supplement'=>['status'=>'found','descriptions'=>['Léonard — レオナルド'],
            'wikipedia_links'=>[['uri'=>'https://fr.wikipedia.org/wiki/Léonard_de_Vinci','asserted_by'=>'Wikidata']]]];
        $compact=GndPersonEvidence::compact($payload);
        $this->assertArrayNotHasKey('wikidata_supplement',$compact);
        $this->assertSame($payload,GndPersonEvidence::expand($compact));
    }

    public function test_checksum_failure_cannot_silently_replace_evidence(): void
    {
        $compact=GndPersonEvidence::compact(['wikidata_supplement'=>['status'=>'found']]);
        $compact['wikidata_supplement_compressed']['sha256']=str_repeat('0',64);
        $this->expectException(\UnexpectedValueException::class);
        GndPersonEvidence::expand($compact);
    }

    public function test_decompressed_size_is_bounded(): void
    {
        $json=json_encode(['text'=>str_repeat('x',2*1024*1024)]);
        $payload=['wikidata_supplement_compressed'=>['encoding'=>'gzip-base64-v1',
            'sha256'=>hash('sha256',$json),'bytes'=>strlen($json),'data'=>base64_encode(gzencode($json))]];
        $this->expectException(\UnexpectedValueException::class);
        GndPersonEvidence::expand($payload);
    }

    public function test_false_declared_size_does_not_bypass_expansion_limit(): void
    {
        $json=json_encode(['text'=>str_repeat('x',2*1024*1024)]);
        $payload=['wikidata_supplement_compressed'=>['encoding'=>'gzip-base64-v1',
            'sha256'=>hash('sha256',$json),'bytes'=>1,'data'=>base64_encode(gzencode($json))]];
        $this->expectException(\UnexpectedValueException::class);
        GndPersonEvidence::expand($payload);
    }

    public function test_corrupt_storage_is_not_editable_and_raw_evidence_is_retained(): void
    {
        $payload=GndPersonEvidence::compact(['wikidata_supplement'=>['status'=>'found']]);
        $payload['wikidata_supplement_compressed']['data']='corrupt';
        $block='[YARM_GND_PERSON_START]'.json_encode($payload).'[YARM_GND_PERSON_END]';
        $parts=(new \Yarm\Yarm\Services\PersonInformation)->split('Manual note'.$block);
        $this->assertFalse($parts['editable']);
        $this->assertNull($parts['gnd']);
        $this->assertSame([$block],$parts['technical']);
        $this->assertSame('Manual note',$parts['manual']);
    }
}
