<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\ImportConversionService;

class MarcRelatedResourceLinkTest extends TestCase
{
    public function test_related_resource_url_and_label_survive_without_becoming_primary_fulltext(): void
    {
        $xml='<collection xmlns="http://www.loc.gov/MARC21/slim"><record><leader>00000nam a2200000 i 4500</leader><controlfield tag="001">RELATED</controlfield><datafield tag="245"><subfield code="a">Title</subfield></datafield><datafield tag="856" ind1="4" ind2="2"><subfield code="u">https://data.onb.ac.at/dtl/5764165</subfield><subfield code="3">Digitales Objekt</subfield></datafield></record></collection>';
        $c=app(ImportConversionService::class); $mods=$c->marc2Mods($xml);
        $doc=new \DOMDocument; $doc->loadXML($mods); $xp=new \DOMXPath($doc); $xp->registerNamespace('m','http://www.loc.gov/mods/v3');
        $this->assertSame(0,$xp->query('//m:mods/m:location/m:url')->length);
        $item=$c->mods2Yarm($mods,'MARC',$xml)[1];
        $this->assertContains('Related resource: Digitales Objekt. Url: https://data.onb.ac.at/dtl/5764165',$item['identifier']['url']);
    }
}
