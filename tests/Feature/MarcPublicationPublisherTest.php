<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\ImportConversionService;

class MarcPublicationPublisherTest extends TestCase
{
    private function convert(string $subfields, string $indicator='1'): string
    {
        $xml='<collection xmlns="http://www.loc.gov/MARC21/slim"><record><leader>01306nam a2200337 c 4500</leader>'
            .'<datafield tag="245"><subfield code="a">Publication regression</subfield></datafield>'
            .'<datafield tag="264" ind1=" " ind2="'.$indicator.'">'.$subfields.'</datafield></record></collection>';
        return app(ImportConversionService::class)->marc2Mods($xml, 'general');
    }

    public function test_one_publisher_with_four_places_is_emitted_once(): void
    {
        $mods=$this->convert('<subfield code="a">Paderborn</subfield><subfield code="a">München</subfield>'
            .'<subfield code="a">Wien</subfield><subfield code="a">Zürich</subfield><subfield code="b">Ferdinand Schöningh</subfield><subfield code="c">2004</subfield>');
        $d=new \DOMDocument;$d->loadXML($mods);$x=new \DOMXPath($d);$x->registerNamespace('m','http://www.loc.gov/mods/v3');
        $this->assertSame(1,$x->query('//m:originInfo/m:publisher')->length);
        $this->assertSame(4,$x->query('//m:originInfo/m:place/m:placeTerm[@type="text"]')->length);
        $row=app(ImportConversionService::class)->mods2Yarm($mods,'MARC')[1];
        $this->assertSame('Ferdinand Schöningh',$row['publisher']);
        $this->assertSame('Paderborn, München, Wien, Zürich',$row['place']);
    }

    public function test_distinct_publisher_groups_are_not_lost(): void
    {
        $mods=$this->convert('<subfield code="a">City A</subfield><subfield code="a">City B</subfield><subfield code="b">Publisher A</subfield>'
            .'<subfield code="a">City C</subfield><subfield code="b">Publisher B</subfield>');
        $d=new \DOMDocument;$d->loadXML($mods);$x=new \DOMXPath($d);$x->registerNamespace('m','http://www.loc.gov/mods/v3');
        $this->assertSame(2,$x->query('//m:originInfo/m:publisher')->length);
        $this->assertSame('Publisher A',$x->evaluate('string((//m:originInfo/m:publisher)[1])'));
        $this->assertSame('Publisher B',$x->evaluate('string((//m:originInfo/m:publisher)[2])'));
    }

    public function test_other_origin_events_do_not_repeat_one_agent_for_multiple_places(): void
    {
        foreach(['0','2','3'] as $indicator){
            $mods=$this->convert('<subfield code="a">City A</subfield><subfield code="a">City B</subfield><subfield code="b">One agent</subfield>',$indicator);
            $d=new \DOMDocument;$d->loadXML($mods);$x=new \DOMXPath($d);$x->registerNamespace('m','http://www.loc.gov/mods/v3');
            $this->assertSame(1,$x->query('//m:originInfo/m:publisher')->length,'264 indicator '.$indicator);
        }
    }

    public function test_two_imprints_in_one_place_keep_both_agents_without_repeating_the_place(): void
    {
        $xml='<collection xmlns="http://www.loc.gov/MARC21/slim"><record><leader>01306nam a2200337 c 4500</leader><datafield tag="245"><subfield code="a">Two imprints</subfield></datafield>'
            .'<datafield tag="264" ind2="1"><subfield code="a">Franckfurt</subfield><subfield code="b">Printer A</subfield></datafield>'
            .'<datafield tag="264" ind2="1"><subfield code="a">Franckfurt</subfield><subfield code="b">Publisher B</subfield></datafield></record></collection>';
        $service=app(ImportConversionService::class);$row=$service->mods2Yarm($service->marc2Mods($xml,'general'),'MARC',$xml)[1];
        $this->assertSame('Franckfurt',$row['place']);
        $this->assertStringContainsString('Printer A',$row['publisher']);
        $this->assertStringContainsString('Publisher B',$row['publisher']);
    }
}
