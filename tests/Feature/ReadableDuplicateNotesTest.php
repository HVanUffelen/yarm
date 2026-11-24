<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\ImportNoteService;

class ReadableDuplicateNotesTest extends TestCase
{
    public function test_editing_decodes_characters_without_changing_evidence_or_export_rules(): void
    {
        $payload = ['import_information' => ['marc' => ['data' => [
            'title' => 'Flämische poëzie — "quoted"',
            'xml' => '<record><title>Flämische</title></record>',
            'literal' => '\\u00e9',
        ]]]];
        $notes = "Bibliographic note.\n[YARM_IMPORTER_NOTE_START]\nImport information\n```json\n"
            .json_encode($payload, JSON_HEX_TAG | JSON_HEX_QUOT)."\n```\n[YARM_IMPORTER_NOTE_END]";
        $service = app(ImportNoteService::class);
        $edited = $service->forEditing($notes);
        $this->assertStringContainsString('Flämische poëzie', $edited);
        $this->assertStringNotContainsString('\\u00e4', $edited);
        $this->assertStringNotContainsString('<record>', $edited);
        preg_match('/```json\s*(.*?)\s*```/s', $edited, $match);
        $this->assertSame($payload, json_decode($match[1], true, 512, JSON_THROW_ON_ERROR));
        $this->assertSame($edited, $service->forEditing($edited));
        $this->assertSame('Bibliographic note.', $service->removeImporterNotes($edited));
        $invalid = "[YARM_IMPORTER_NOTE_START]\n```json\n{broken}\n```\n[YARM_IMPORTER_NOTE_END]";
        $this->assertSame($invalid, $service->forEditing($invalid));
        $this->assertSame('Literal \\u00e9', $service->forEditing('Literal \\u00e9'));
    }
}
