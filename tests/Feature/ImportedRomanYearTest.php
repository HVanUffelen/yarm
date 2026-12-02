<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\Request;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ImportRefPreparationService;

class ImportedRomanYearTest extends TestCase
{
    public function test_canonical_roman_publication_years_preserve_the_printed_date(): void
    {
        $method=new \ReflectionMethod(ImportRefPreparationService::class,'fillYear');
        foreach(['Anno M. DC. XXIII.'=>1623,'Jm Jar M.DC.XIX.'=>1619,'Im Jahr M.DC.XIX.'=>1619,'MDCXXIII'=>1623,'[MDCCLXXIX]'=>1779,'MCMXXVI'=>1926,'Anno MDCIIII'=>1604,'Anno, M. D. LXXXIIII.'=>1584,'MDCIIIII'=>0,'IC'=>0] as $printed=>$expected) {
            $ref=new Ref;$method->invoke(app(ImportRefPreparationService::class),new Request(['year'=>$printed]),$ref,'year');
            $this->assertSame($expected,$ref->year,$printed);$this->assertSame($printed,$ref->comments_on_year);
        }
    }
}
