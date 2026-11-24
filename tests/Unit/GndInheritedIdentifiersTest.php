<?php

namespace Yarm\Yarm\Tests\Unit;

use Tests\TestCase;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Services\GndInheritedIdentifiers;

class GndInheritedIdentifiersTest extends TestCase
{
    private function link(string $authority, string $id): array
    {
        return ['authority'=>$authority,'identifier'=>$id,'asserted_by'=>'GND','verification'=>'inherited'];
    }

    public function test_pre_existing_id_is_preserved_without_reclassifying_its_provenance(): void
    {
        $plan=(new GndInheritedIdentifiers)->plan(new Name(['VIAF_id'=>'95712131']),[$this->link('VIAF','95712131')]);
        $this->assertSame([],$plan['updates']);
        $this->assertSame([],$plan['provenance']);
    }

    public function test_inherited_marker_survives_removed_source_link_but_does_not_follow_an_editorial_replacement(): void
    {
        $marker=['VIAF_id'=>$this->link('VIAF','95712131')];
        $service=new GndInheritedIdentifiers;
        $this->assertSame($marker,$service->plan(new Name(['VIAF_id'=>'95712131']),[],$marker)['provenance']);
        $changed=$service->plan(new Name(['VIAF_id'=>'777']),[],$marker);
        $this->assertSame([],$changed['updates']);$this->assertSame([],$changed['provenance']);
    }

    public function test_invalid_unattributed_and_conflicting_wikidata_links_do_not_fill_ids(): void
    {
        $links=[$this->link('VIAF','invalid'),$this->link('Wikidata','Q1933136'),
            ['authority'=>'ISNI','identifier'=>'0000000122380057']];
        $this->assertSame([],(new GndInheritedIdentifiers)->plan(new Name,$links,[],false)['updates']);
    }
}
