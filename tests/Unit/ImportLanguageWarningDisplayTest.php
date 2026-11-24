<?php

namespace Tests\Unit;

use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ReferenceDataResolver;

class ImportLanguageWarningDisplayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $resolver = \Mockery::mock(ReferenceDataResolver::class);
        $resolver->shouldReceive('statusId')->with('Checked')->andReturn(42);
        $this->app->instance(ReferenceDataResolver::class, $resolver);
    }

    private function notes(string $extra = ''): string
    {
        return "Original bibliographic note.\n[YARM_IMPORTER_NOTE_START]\nImport information\n"
            ."- Language review: AI-only language suggestion; review required.\n".$extra
            ."```json\n".json_encode(['import_information'=>['language'=>['data'=>[
                'auto_checked'=>false, 'reason'=>'AI-only language suggestion; review required.',
            ]]]])."\n```\n[YARM_IMPORTER_NOTE_END]";
    }

    public function test_checked_record_suppresses_active_language_warning_without_altering_evidence(): void
    {
        if (!class_exists(\Yarm\CatalogImport\Services\CatalogImportNotes::class)) {
            $this->markTestSkipped('Optional Catalog Import integration package is not installed.');
        }
        $ref = new Ref();
        $ref->status_id = 42;
        $ref->notes = $this->notes();
        $before = $ref->notes;
        $html = $ref->convertMarkdownToHTML($ref->notes);
        $this->assertStringContainsString('Original bibliographic note.', $html);
        $this->assertStringNotContainsString('alert-warning', $html);
        $this->assertSame($before, $ref->notes);
        $this->assertFalse(\Yarm\CatalogImport\Services\CatalogImportNotes::metadata($ref->notes)['import_information']['language']['data']['auto_checked']);
    }

    public function test_imported_and_auto_checked_records_still_show_the_pending_warning(): void
    {
        foreach ([43,44] as $status) {
            $ref = new Ref();
            $ref->status_id = $status;
            $html = $ref->convertMarkdownToHTML($this->notes());
            $this->assertStringContainsString('alert-warning', $html);
            $this->assertStringContainsString('Language review:', $html);
        }
    }

    public function test_checked_record_retains_other_warnings_and_reopening_restores_language_warning(): void
    {
        $ref = new Ref();
        $ref->status_id = 42;
        $notes = $this->notes("- Invalid source identifiers: expand Import information.\n");
        $html = $ref->convertMarkdownToHTML($notes);
        $this->assertStringContainsString('alert-warning', $html);
        $this->assertStringContainsString('Invalid source identifiers', $html);
        $this->assertStringNotContainsString('Language review:', $html);
        $ref->status_id = 44;
        $this->assertStringContainsString('Language review:', $ref->convertMarkdownToHTML($notes));
    }
}
