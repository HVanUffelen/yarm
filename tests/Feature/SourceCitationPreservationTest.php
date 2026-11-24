<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\ImportConversionService;
use Yarm\Yarm\Services\ImportNoteService;
use Yarm\Yarm\Services\ImportProfileService;
use Yarm\Yarm\Services\ImportSourceCitationService;

class SourceCitationPreservationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('yarm-import.profiles.BNTL', [
            'source_library'=>'Data imported from Database BNTL',
            'marc_510_citations'=>['preserve_in_notes'=>true],
        ]);
    }

    private function source(): string
    {
        return <<<'XML'
<collection xmlns="http://www.loc.gov/MARC21/slim"><record>
<leader>00000nam a2200000 i 4500</leader><controlfield tag="001">CITE-1</controlfield>
<controlfield tag="003">BNTL</controlfield>
<datafield tag="245" ind1=" " ind2=" "><subfield code="a">Cited book</subfield></datafield>
<datafield tag="500" ind1=" " ind2=" "><subfield code="a">Existing note</subfield></datafield>
<datafield tag="510" ind1="4" ind2=" "><subfield code="a">Reviewer. In: Journal &amp; Review.</subfield><subfield code="c">12–14</subfield><subfield code="x">1234-5678</subfield><subfield code="a">Repeated subfield</subfield><subfield code="u">https://example.org/?a=1&amp;b=2</subfield><subfield code="9">&lt;br&gt;Original source markup</subfield></datafield>
<datafield tag="510" ind1=" " ind2=" "><subfield code="a">Reviewer. In: Journal &amp; Review.</subfield></datafield>
</record><record><leader>00000nam a2200000 i 4500</leader><datafield tag="245" ind1=" " ind2=" "><subfield code="a">No citations</subfield></datafield></record></collection>
XML;
    }

    public function test_conversion_preserves_repeated_510_fields_and_all_subfields_in_source_order(): void
    {
        $source = $this->source();
        $conversion = app(ImportConversionService::class);
        $items = $conversion->mods2Yarm($conversion->marc2Mods($source, 'BNTL'), 'MARC', $source);
        $citations = $items[1]['marc_510_citations'];
        $this->assertCount(2, $citations);
        $this->assertSame(['a', 'c', 'x', 'a', 'u', '9'], array_column($citations[0]['subfields'], 'code'));
        $this->assertSame('4', $citations[0]['ind1']);
        $this->assertSame(' ', $citations[0]['ind2']);
        $this->assertSame(2, $citations[1]['position']);
        $this->assertSame('<br>Original source markup', $citations[0]['subfields'][5]['value']);
        $this->assertArrayNotHasKey('marc_510_citations', $items[2]);
        $this->assertArrayNotHasKey('container', $items[1]);
    }

    public function test_saved_note_payload_round_trips_and_survives_importer_note_cleanup(): void
    {
        $service = app(ImportSourceCitationService::class);
        $items = $service->extract([1=>['marc_record_identifier'=>'CITE-1', 'marc_record_identifier_source'=>'BNTL']], $this->source(), 'MARC');
        $notes = $service->appendToNotes('Existing note', $items[1], 'BNTL');
        $this->assertStringStartsWith('Existing note', $notes);
        $this->assertStringContainsString("Related citations / reviews (MARC 510)\n1. Reviewer.", $notes);
        $this->assertStringContainsString("\n2. Reviewer.", $notes);
        $this->assertStringNotContainsString('<br>', $notes);
        $clean = app(ImportNoteService::class)->removeImporterNotes($notes . "\n[YARM_IMPORTER_NOTE_START]\nTemporary audit note\n[YARM_IMPORTER_NOTE_END]");
        $payload = $service->readFromNotes($clean);
        $this->assertSame(1, $payload['version']);
        $this->assertSame('BNTL', $payload['source_profile']);
        $this->assertSame('CITE-1', $payload['record_identifier']);
        $this->assertSame('BNTL', $payload['record_identifier_source']);
        $this->assertSame($items[1]['marc_510_citations'], $payload['citations']);
        $this->assertSame('No citation', $service->appendToNotes('No citation', [], 'BNTL'));
        $this->assertNull($service->readFromNotes('No citation'));
    }

    public function test_only_bntl_opts_into_source_citation_notes(): void
    {
        $profiles = app(ImportProfileService::class);
        $this->assertTrue(data_get($profiles->profileByKey('BNTL'), 'marc_510_citations.preserve_in_notes'));
        $this->assertFalse(data_get($profiles->profileByKey('UBW'), 'marc_510_citations.preserve_in_notes', false));
        $this->assertSame([1=>[]], app(ImportSourceCitationService::class)->extract([1=>[]], $this->source(), 'MODS XML'));
    }
}
