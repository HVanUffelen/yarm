<?php

namespace Yarm\Yarm\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Services\GndIdentifier;
use Yarm\Yarm\Services\GndPersonMapper;

class GndSupplementaryDataTest extends TestCase
{
    public function test_normalization_requires_one_consistent_identifier(): void
    {
        foreach (['129016586','https://d-nb.info/gnd/129016586','(DE-588)129016586',
            '129016586 https://d-nb.info/gnd/129016586 (DE-101'] as $value) {
            $this->assertSame('129016586',GndIdentifier::normalize($value));
        }
        foreach (['129016586 https://d-nb.info/gnd/118540645 (DE-101',
            'Jan 129016586','https://evil.test/gnd/129016586','129016586;118540645'] as $value) {
            $this->assertNull(GndIdentifier::normalize($value));
        }
    }

    public function test_wikipedia_commons_credits_and_country_associations_are_preserved(): void
    {
        $image='https://commons.wikimedia.org/wiki/Special:FilePath/Bertus%20Aafjes.jpg';
        $mapped=(new GndPersonMapper)->map(['status'=>'found','data'=>[
            'sameAs'=>[['id'=>'https://de.wikipedia.org/wiki/Bertus_Aafjes'],['id'=>'https://en.wikipedia.org/wiki/Bertus_Aafjes']],
            'geographicAreaCode'=>[['id'=>'https://d-nb.info/standards/vocab/gnd/geographic-area-code#XA-NL','label'=>'Niederlande']],
            'depiction'=>[['id'=>$image,'url'=>'https://commons.wikimedia.org/wiki/File:Bertus_Aafjes.jpg',
                'creatorName'=>['Photographer'],'creditText'=>['Archive'],'license'=>[['name'=>'CC0','id'=>'https://creativecommons.org/publicdomain/zero/1.0/']]]],
        ]]);
        $this->assertSame($image,$mapped['fields']['WIKIDATA_image']);
        $this->assertSame('https://de.wikipedia.org/wiki/Bertus_Aafjes;https://en.wikipedia.org/wiki/Bertus_Aafjes',$mapped['fields']['xLink']);
        $this->assertSame('Wikipedia',$mapped['links'][0]['authority']);
        $this->assertSame(['Photographer'],$mapped['images'][0]['creatorName']);
        $this->assertSame('CC0',$mapped['images'][0]['license'][0]['name']);
        $this->assertSame('XA-NL',$mapped['country_associations'][0]['code']);
        $this->assertArrayNotHasKey('nationality',$mapped['fields']);
        $this->assertArrayNotHasKey('WIKIDATA_id',$mapped['fields']);
    }

    public function test_untrusted_urls_and_ambiguous_images_do_not_fill_display_fields(): void
    {
        $mapper=new GndPersonMapper;
        foreach (['https://de.wikipedia.org.evil.test/wiki/Person','https://user@de.wikipedia.org/wiki/Person',
            'javascript:alert(1)','https://de.wikipedia.org/wiki/Person%0Aevil','https://de.wikipedia.org/wiki/One;Two'] as $url) {
            $r=$mapper->map(['status'=>'found','data'=>['sameAs'=>[['id'=>$url]],'depiction'=>[['id'=>$url]]]]);
            $this->assertArrayNotHasKey('xLink',$r['fields']);
            $this->assertArrayNotHasKey('WIKIDATA_image',$r['fields']);
        }
        $r=$mapper->map(['status'=>'found','data'=>['depiction'=>[
            ['id'=>'https://commons.wikimedia.org/wiki/Special:FilePath/One.jpg'],
            ['id'=>'https://commons.wikimedia.org/wiki/Special:FilePath/Two.jpg'],
        ]]]);
        $this->assertArrayNotHasKey('WIKIDATA_image',$r['fields']);
        $this->assertCount(2,$r['images']);
    }
}
