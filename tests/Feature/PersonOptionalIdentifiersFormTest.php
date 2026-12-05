<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Illuminate\Pagination\LengthAwarePaginator;

class PersonOptionalIdentifiersFormTest extends TestCase
{
    public function test_orcid_and_gnd_are_optional_in_person_administration_form(): void
    {
        session(['hideLayout'=>true]);
        $columns=collect(['id','name','VIAF_id','ORCID_id','GND_id','ISNI_id'])->map(fn($field)=>(object)['Field'=>$field,'Type'=>'varchar(255)']);
        $bufferLevel=ob_get_level();
        $html=view('yarm::ydbviews.admin_tables.admin.adminTables',[
            'TblName'=>'names','TblModel'=>'name','TblColNames'=>$columns,'TblData'=>new LengthAwarePaginator([],0,20),
        ])->render();
        while(ob_get_level()>$bufferLevel)ob_end_clean();
        $dom=new \DOMDocument;@$dom->loadHTML($html);$xpath=new \DOMXPath($dom);
        foreach(['ORCID_id','GND_id','ISNI_id'] as $field){
            $input=$xpath->query('//form[@id="tblDataForm"]//input[@name="'.$field.'"]')->item(0);
            $this->assertNotNull($input);$this->assertFalse($input->hasAttribute('required'));
        }
        $this->assertTrue($xpath->query('//form[@id="tblDataForm"]//input[@name="name"]')->item(0)->hasAttribute('required'));
    }
}
