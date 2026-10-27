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
