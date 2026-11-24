<?php

namespace Tests\Unit;

use Tests\TestCase;
use Yarm\CatalogImport\Services\CatalogImportNotes;
use Yarm\Lod\Services\CatalogEvidenceReader;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ImportConversionService;
use Yarm\Yarm\Services\ImportRefPreparationService;

class ImportMachineEvidencePreservationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!class_exists(CatalogImportNotes::class) || !class_exists(CatalogEvidenceReader::class)) {
            $this->markTestSkipped('Optional Catalog Import and LOD integration packages are not installed.');
        }
    }
    public function test_full_preparation_keeps_evidence_out_of_bibliographic_note_segmentation(): void
    {
        $previous=\Illuminate\Support\Facades\DB::getDefaultConnection();
        config(['database.connections.note_blocks'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''],
            'yarm-import.profiles.ANL.source_language_hints.enabled'=>false]);
        \Illuminate\Support\Facades\DB::setDefaultConnection('note_blocks');
        try {
            \Illuminate\Support\Facades\DB::getSchemaBuilder()->create('refs',function($t){
                $t->id();foreach(['title','notes','year','type_id','status_id','genre_id','source_library','physical_description'] as $f)$t->text($f)->nullable();
            });
            \Illuminate\Support\Facades\DB::getSchemaBuilder()->create('roles',function($t){$t->id();$t->text('name');$t->text('enabled');});
            foreach(['groups','types','languages','genres','names','publishers','places','keywords','identifiers'] as $table) {
                \Illuminate\Support\Facades\DB::getSchemaBuilder()->create($table,function($t){$t->id();$t->text('name')->nullable();$t->text('enabled')->nullable();$t->text('code')->nullable();$t->integer('ref_id')->nullable();$t->integer('identifier_type_id')->nullable();$t->text('value')->nullable();});
            }
            foreach(['group_ref'=>'group_id','name_ref'=>'name_id','publisher_ref'=>'publisher_id','place_ref'=>'place_id','keyword_ref'=>'keyword_id','identifier_ref'=>'identifier_id'] as $table=>$foreign) {
                \Illuminate\Support\Facades\DB::getSchemaBuilder()->create($table,function($t)use($foreign){$t->integer('ref_id')->nullable();$t->integer($foreign)->nullable();$t->integer('role_id')->nullable();$t->integer('position')->nullable();$t->timestamps();});
            }
            $resolver=\Mockery::mock(\Yarm\Yarm\Services\ReferenceDataResolver::class);
            $resolver->shouldReceive('typeId')->andReturn(1);
            $resolver->shouldReceive('statusId')->andReturn(2);
            $resolver->shouldReceive('genreId')->andReturn(3);
            $resolver->shouldReceive('identifierTypeId')->andReturn(1);
            $resolver->shouldReceive('licenseId')->andReturn(1);
            $this->app->instance(\Yarm\Yarm\Services\ReferenceDataResolver::class,$resolver);
            $payload=['version'=>1,'source'=>'ANL','original_record'=>['xml'=>'Archived text; Statement of responsibility: preserved','sha256'=>'source-hash']];
            $block='[YARM_CATALOG_MARC_EVIDENCE_START]'."\n".json_encode($payload)."\n[YARM_CATALOG_MARC_EVIDENCE_END]";
            [$ref]=app(ImportRefPreparationService::class)->setRefAndData([
                'title'=>'Archive test','year'=>'2000','notes'=>'Edition: First; Statement of responsibility: Translator '.$block,
            ],'ANL');
            $this->assertStringContainsString($block,$ref->notes);
            $ref->notes=app(CatalogImportNotes::class)->consolidate($ref->notes);
            $metadata=CatalogImportNotes::metadata($ref->notes);
            $this->assertSame($payload,$metadata['import_information']['marc']['data']);
            $visible=app(\Yarm\Yarm\Services\ImportNoteService::class)->removeImporterNotes($ref->notes);
            $this->assertStringContainsString('Translator',$visible);
            $this->assertStringNotContainsString('original_record',$visible);
            $this->assertStringNotContainsString('YARM_CATALOG_MARC_EVIDENCE',$visible);
        } finally {\Illuminate\Support\Facades\DB::setDefaultConnection($previous);\Illuminate\Support\Facades\DB::purge('note_blocks');}
    }
    public function test_marc_archive_survives_conversion_note_cleanup_consolidation_and_lod_reading(): void
    {
        $xml = <<<'XML'
<collection xmlns="http://www.loc.gov/MARC21/slim">
  <record>
    <leader>00000nam a2200000 i 4500</leader>
    <controlfield tag="001">ARCHIVE-TEST</controlfield>
    <datafield tag="245"><subfield code="a">Archive test</subfield></datafield>
    <datafield tag="500"><subfield code="a">Double   spaces and quoted "text".</subfield></datafield>
  </record>
</collection>
XML;
        $conversion = app(ImportConversionService::class);
        $item = $conversion->mods2Yarm($conversion->marc2Mods($xml, 'BNTL'), 'MARC', $xml)[1];
        $cleanup = new \ReflectionMethod(ImportRefPreparationService::class, 'normalizeImportedNotes');
        $notes = $cleanup->invoke(app(ImportRefPreparationService::class), $item['notes']);
        $notes = app(CatalogImportNotes::class)->consolidate($notes);
        $ref = new Ref();
        $ref->id = 1;
        $ref->source_library = 'BNTL (ARCHIVE-TEST)';
        $ref->notes = $notes;
        $evidence = (new CatalogEvidenceReader())->read($ref);
        $archive = $evidence['evidence']['marc']['original_record'];
        $this->assertSame(hash('sha256', $archive['xml']), $archive['sha256']);
        $this->assertStringContainsString("\n    ", $archive['xml']);
        $this->assertStringContainsString('Double   spaces', $archive['xml']);
        $this->assertSame('catalog-marc-normalizer-v2', $archive['mapping_version']);
        $doc = new \DOMDocument();
        $this->assertTrue($doc->loadXML($archive['xml'], LIBXML_NONET));
    }

    public function test_descriptive_notes_are_normalized_but_machine_json_is_preserved_byte_for_byte(): void
    {
        $block = '[YARM_CATALOG_MARC_EVIDENCE_START]'."\n"
            .'{"xml":"line one\\n  line two","value":"double   spaces"}' ."\n"
            .'[YARM_CATALOG_MARC_EVIDENCE_END]';
        $method = new \ReflectionMethod(ImportRefPreparationService::class, 'normalizeImportedNotes');
        $notes = $method->invoke(app(ImportRefPreparationService::class), 'Description\\nNext   line' ."\n".$block);
        $this->assertStringContainsString("Description\nNext line", $notes);
        $this->assertStringContainsString($block, $notes);
    }

    public function test_protected_blocks_still_undergo_html_validation(): void
    {
        $method = new \ReflectionMethod(ImportRefPreparationService::class, 'normalizeImportedNotes');
        $this->expectException(\InvalidArgumentException::class);
        $method->invoke(app(ImportRefPreparationService::class), '[YARM_CATALOG_MARC_EVIDENCE_START]<script>alert(1)</script>[YARM_CATALOG_MARC_EVIDENCE_END]');
    }
}
