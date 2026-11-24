<?php

namespace Yarm\Yarm\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Services\NameAuthorityIdentifierRegistry;
use Yarm\Yarm\Services\NameAuthorityEnrichmentService;

class NameAuthorityViafSourceIdentifierTest extends TestCase
{
    public function test_gnd_storage_rejects_ambiguous_ids_and_cleans_consistent_legacy_composites(): void
    {
        $service=new class(new NameAuthorityIdentifierRegistry) extends NameAuthorityEnrichmentService {
            public function storage(string $value): array {$log=[];$result=$this->normalizeIdentifierForStorage('GND_id',$value,$log);return [$result,$log];}
        };
        $this->assertSame(['129016586',[]],$service->storage('129016586 https://d-nb.info/gnd/129016586 (DE-101'));
        [$value,$log]=$service->storage('129016586 https://d-nb.info/gnd/118540645');
        $this->assertSame('',$value);$this->assertNotEmpty($log);
    }
    public function test_viaf_source_separator_is_not_part_of_the_authority_identifier(): void
    {
        $registry=new NameAuthorityIdentifierRegistry;
        $registry->register('GND_id','DNB','DNB');
        $registry->register('ISNI_id','ISNI','ISNI','nsid');
        $service=new class($registry) extends NameAuthorityEnrichmentService {
            public array $cluster=[];
            public function getViafCluster(string $viafId): array {return $this->cluster;}
            public function identifiers(): array {return $this->getIdentifiersFromViaf('123');}
        };
        $service->cluster=['sources'=>['source'=>[
            ['#text'=>'DNB|118540645','@nsid'=>'118540645'],
            ['#text'=>'ISNI|0000000121447336','@nsid'=>'0000000121447336'],
            ['#text'=>'WKP|Q275175','@nsid'=>'Q275175'],
        ]]];
        $result=$service->identifiers();
        $this->assertSame('118540645',$result['GND_id']);
        $this->assertSame('0000000121447336',$result['ISNI_id']);
        $this->assertSame('Q275175',$result['WIKIDATA_id']);
        $service->cluster=['sources'=>['source'=>[['content'=>'DNB118503057']]]];
        $this->assertSame('118503057',$service->identifiers()['GND_id']);
    }
}
