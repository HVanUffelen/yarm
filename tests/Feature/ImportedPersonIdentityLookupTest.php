<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Services\BibliographicEntityLookup;

class ImportedPersonIdentityLookupTest extends TestCase
{
    public function test_identifier_first_lookup_preserves_people_and_rejects_conflicting_or_ambiguous_evidence(): void
    {
        $previous=DB::getDefaultConnection();config(['database.connections.person_lookup'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);DB::setDefaultConnection('person_lookup');
        try {
            DB::getSchemaBuilder()->create('names',function($t){$t->id();$t->string('name');$t->string('first_name')->nullable();$t->string('GND_id')->nullable();$t->string('VIAF_id')->nullable();});
            DB::table('names')->insert([
                ['id'=>1,'name'=>'Canonical','first_name'=>'Full Name','GND_id'=>'123','VIAF_id'=>'456'],
                ['id'=>2,'name'=>'Variant','first_name'=>'F.','GND_id'=>'789','VIAF_id'=>'987'],
            ]);
            $lookup=app(BibliographicEntityLookup::class);
            $this->assertSame(1,$lookup->importedPerson('Variant','F.',['GND_id'=>'123'])->id);
            $this->assertSame(1,$lookup->importedPerson('Other spelling',null,['VIAF_id'=>'456'])->id);
            $this->assertSame(1,$lookup->importedPerson('Canonical','Full Name')->id);
            $this->assertNull($lookup->importedPerson('Canonical','Full Name',['GND_id'=>'999']));
            foreach ([['GND_id'=>'123','VIAF_id'=>'987'],['GND_id'=>'123','VIAF_id'=>'999']] as $ids) {
                try {$lookup->importedPerson('Variant','F.',$ids);$this->fail('Conflicting identifiers accepted');}
                catch(\UnexpectedValueException $e){$this->assertStringContainsString('editorial review',$e->getMessage());}
            }
            DB::table('names')->insert(['id'=>3,'name'=>'Canonical','first_name'=>'Full Name','GND_id'=>'123','VIAF_id'=>null]);
            foreach ([['GND_id'=>'123'],[]] as $ids) {
                try {$lookup->importedPerson('Canonical','Full Name',$ids);$this->fail('Ambiguous identity accepted');}
                catch(\UnexpectedValueException $e){$this->assertStringContainsString('review',$e->getMessage());}
            }
            $this->assertSame(3,DB::table('names')->count());
            $this->assertSame('Full Name',DB::table('names')->where('id',1)->value('first_name'));
        } finally {DB::setDefaultConnection($previous);DB::purge('person_lookup');}
    }
}
