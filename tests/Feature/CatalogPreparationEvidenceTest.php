<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\CatalogImport\Services\CatalogImportNotes;
use Yarm\Yarm\Services\ImportConversionService;
use Yarm\Yarm\Services\ImportRefPreparationService;
use Yarm\Yarm\Services\ReferenceDataResolver;

class CatalogPreparationEvidenceTest extends TestCase
{
    private string $previous;
    protected function setUp(): void
    {
        parent::setUp();$this->previous=DB::getDefaultConnection();
        if (!class_exists(CatalogImportNotes::class)) {
            $this->markTestSkipped('Optional Catalog Import integration package is not installed.');
        }
        config(['database.connections.preparation_evidence'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''],
            'yarm-import.profiles.ANL.source_language_hints.enabled'=>false]);
        DB::setDefaultConnection('preparation_evidence');
        DB::getSchemaBuilder()->create('refs',function($t){
            $t->id();foreach(['title','notes','year','comments_on_year','type_id','status_id','genre_id','source_library','physical_description'] as $f)$t->text($f)->nullable();
        });
        foreach(['roles','groups','types','languages','genres','names','publishers','places','keywords','identifiers'] as $table){
            DB::getSchemaBuilder()->create($table,function($t){$t->id();$t->text('name')->nullable();$t->text('enabled')->nullable();$t->text('code')->nullable();$t->integer('ref_id')->nullable();$t->integer('identifier_type_id')->nullable();$t->text('value')->nullable();});
        }
        foreach(['group_ref'=>'group_id','name_ref'=>'name_id','publisher_ref'=>'publisher_id','place_ref'=>'place_id','keyword_ref'=>'keyword_id','identifier_ref'=>'identifier_id'] as $table=>$foreign){
            DB::getSchemaBuilder()->create($table,function($t)use($foreign){$t->integer('ref_id')->nullable();$t->integer($foreign)->nullable();$t->integer('role_id')->nullable();$t->integer('position')->nullable();$t->timestamps();});
        }
        $resolver=\Mockery::mock(ReferenceDataResolver::class);
        $resolver->shouldReceive('typeId')->andReturnUsing(fn($name)=>[
            'Book Whole'=>1,'Manuscript'=>2,'Miscellaneous'=>3,'Movie'=>4,'Composition'=>5,
        ][$name]??null);
        $resolver->shouldReceive('statusId')->andReturn(10);
        $resolver->shouldReceive('genreId')->andReturn(20);
        $resolver->shouldReceive('identifierTypeId')->andReturn(30);
        $resolver->shouldReceive('licenseId')->andReturn(40);
        $this->app->instance(ReferenceDataResolver::class,$resolver);
    }
    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->previous);DB::purge('preparation_evidence');parent::tearDown();
    }
    private function prepare(string $pair,string $year='2000',string $fields=''): array
    {
        $leader=substr_replace('00000nam a2200000 a 4500',$pair,6,2);
        $xml='<collection xmlns="http://www.loc.gov/MARC21/slim"><record><leader>'.$leader.'</leader>'
            .'<controlfield tag="001">PREPARATION-TEST</controlfield>'
            .'<datafield tag="245" ind1="0" ind2="0"><subfield code="a">Preparation test</subfield></datafield>'
            .'<datafield tag="264" ind1=" " ind2="1"><subfield code="c">'.$year.'</subfield></datafield>'
            .'<datafield tag="500" ind1=" " ind2=" "><subfield code="a">Statement of responsibility: A; B</subfield></datafield>'
            .$fields.'</record></collection>';
        $conversion=app(ImportConversionService::class);
        $item=$conversion->mods2Yarm($conversion->marc2Mods($xml,'ANL'),'MARC',$xml)[1];
        return app(ImportRefPreparationService::class)->setRefAndData($item,'ANL');
    }
    public function test_full_preparation_classifies_protected_marc_evidence_and_keeps_it_archived(): void
    {
        foreach(['am'=>1,'tm'=>2,'tc'=>2,'aa'=>3,'jm'=>3,'gm'=>4,'cm'=>5] as $pair=>$type){
            [$ref,$data]=$this->prepare($pair);
            $this->assertSame($type,$ref->type_id,$pair);
            $this->assertFalse($data->boolean('import_classification_review_required'));
            $metadata=CatalogImportNotes::metadata(app(CatalogImportNotes::class)->consolidate($ref->notes));
            $xml=$metadata['import_information']['marc']['data']['original_record']['xml'];
            $this->assertStringContainsString($pair,substr($xml,strpos($xml,'<leader>')+8,24));
            $this->assertStringContainsString('ANL type:',$ref->notes);
            $this->assertStringNotContainsString('original_fields',app(\Yarm\Yarm\Services\ImportNoteService::class)->removeImporterNotes(app(CatalogImportNotes::class)->consolidate($ref->notes)));
        }
    }
    public function test_manuscript_printed_override_is_applied_in_full_preparation(): void
    {
        [$ref]=$this->prepare('tm','2000','<datafield tag="250" ind1=" " ind2=" "><subfield code="a">Druckausgabe</subfield></datafield>');
        $this->assertSame(1,$ref->type_id);
        $this->assertStringContainsString('overrides manuscript-text leader',$ref->notes);
    }
    public function test_bracketed_years_and_ranges_keep_source_dates_without_smallint_overflow(): void
    {
        foreach(['[1970-2008?]'=>0,'[2002]'=>2002,'ca. 1900'=>1900,'1890 [1900]'=>1900] as $printed=>$year){
            [$ref]=$this->prepare('tm',$printed);
            $this->assertSame($year,(int)$ref->year,$printed);
            $this->assertSame($printed,$ref->comments_on_year);
        }
    }

    public function test_bracketed_closed_ranges_use_first_year_and_unbracketed_comment(): void
    {
        foreach (['[1960-1970]'=>[1960,'1960-1970'], '[1942-2003]'=>[1942,'1942-2003'],
            '[1960–1970]'=>[1960,'1960–1970'], '[ 1960 - 1970 ]'=>[1960,'1960 - 1970'],
            '[1960-1960]'=>[1960,'1960-1960'], '[1970-1960]'=>[0,'[1970-1960]']] as $printed=>$expected) {
            [$ref] = $this->prepare('tm', $printed);
            $this->assertSame($expected[0], (int) $ref->year, $printed);
            $this->assertSame($expected[1], $ref->comments_on_year, $printed);
        }
    }

    public function test_contents_page_ranges_remain_complete_and_outside_physical_description(): void
    {
        $this->mock(\Yarm\CatalogImport\Services\CatalogTranslatorAiReviewer::class,
            fn($mock)=>$mock->shouldReceive('review')->andReturn(['determination'=>'none']));
        $contents='Anhang zum zweyten Theil. Descriptiones Animalium [Seite 701 - 732]. Descriptiones plantarum [Seite 733 - 744]';
        [$ref]=$this->prepare('am','1773',
            '<datafield tag="300"><subfield code="a">5 ungezählte Seiten, Seite 372-744, 6 ungezählte Seiten, Blätter 9 - 14</subfield><subfield code="b">Karten</subfield></datafield>'
            .'<datafield tag="546"><subfield code="a">In Fraktur</subfield></datafield>'
            .'<datafield tag="505"><subfield code="a">'.$contents.'</subfield></datafield>');
        $human=app(\Yarm\Yarm\Services\ImportNoteService::class)->removeImporterNotes(
            app(CatalogImportNotes::class)->consolidate($ref->notes));
        $this->assertStringContainsString($contents,$human);
        $this->assertStringContainsString('**Table of contents**',$human);
        $this->assertStringNotContainsString('TableOfContents:',$ref->physical_description);
        $this->assertStringContainsString('In Fraktur',$ref->physical_description);
        $this->assertStringNotContainsString("732]\n\n",$human);
    }
}
