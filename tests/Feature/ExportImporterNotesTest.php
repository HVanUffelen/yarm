<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ImportNoteService;

class ExportImporterNotesTest extends TestCase
{
    public static function exportFormats(): array
    {
        return array_map(static fn ($format) => [$format], [
            'mods', 'ris', 'bibtex', 'endnote', 'isi', 'json', 'excel', 'word', 'odt', 'html',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('exportFormats')]
    public function test_all_export_formats_exclude_importer_notes(string $format): void
    {
        config(['database.default' => 'export_format_notes', 'database.connections.export_format_notes' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        \Illuminate\Support\Facades\Schema::create('roles', function ($table) { $table->id(); $table->string('name'); });
        $ref = new ExportNoteFixtureRef;
        $ref->id = 123;
        $ref->updated_at = now();
        $ref->notes = "Bibliographic note before.\n\n" . ImportNoteService::START_MARKER
            . "\nImporter actions during import\n- Internal correction\n" . ImportNoteService::END_MARKER
            . "\n\nBibliographic note after.\n\nAuto-check failed: internal failure";
        $stored = $ref->notes;
        $query = \Mockery::mock(\Yarm\Yarm\Services\ExportQueryWorkflowService::class);
        $query->shouldReceive('searchData')->once()->andReturn(collect([$ref]));
        $this->app->instance(\Yarm\Yarm\Services\ExportQueryWorkflowService::class, $query);
        $controller = new class extends ExportController {
            public function makeAndReformatRecord($record, $type, $formatCitation)
            {
                // Force notes into the citation to verify the input to every
                // document renderer, regardless of citation-style choices.
                return '<p>' . htmlspecialchars($record->notes, ENT_QUOTES, 'UTF-8') . '</p>';
            }
        };
        $response = $controller->export(new Request(['export_as' => $format, 'group' => '', 'output' => 'browser']));
        $this->assertSame(200, $response->getStatusCode());
        $text = $response->getContent();
        if (in_array($format, ['excel', 'word', 'odt'], true)) {
            $file = tempnam(sys_get_temp_dir(), 'yarm_export_notes_');
            try {
                file_put_contents($file, $text);
                $zip = new \ZipArchive;
                $this->assertTrue($zip->open($file));
                $entry = match ($format) {
                    'excel' => 'xl/sharedStrings.xml', 'word' => 'word/document.xml', 'odt' => 'content.xml',
                };
                $text = html_entity_decode(strip_tags($zip->getFromName($entry)), ENT_QUOTES | ENT_XML1, 'UTF-8');
                $zip->close();
            } finally {
                unlink($file);
            }
        }
        foreach (['Bibliographic note before.', 'Bibliographic note after.'] as $public) {
            if ($format !== 'isi') {
                $this->assertStringContainsString($public, $text);
            }
        }
        foreach (['YARM_IMPORTER_NOTE', 'Importer actions during import', 'Internal correction', 'Auto-check failed:', 'internal failure'] as $internal) {
            $this->assertStringNotContainsString($internal, $text);
        }
        $this->assertSame($stored, $ref->notes);
    }

    public function test_pdf_renderer_receives_only_bibliographic_notes(): void
    {
        $ref = new ExportNoteFixtureRef;
        $ref->id = 123;
        $ref->notes = 'Public note.' . "\n" . ImportNoteService::START_MARKER
            . "\nInternal correction\n" . ImportNoteService::END_MARKER . "\nAuto-check failed: internal failure";
        $stored = $ref->notes;
        $query = \Mockery::mock(\Yarm\Yarm\Services\ExportQueryWorkflowService::class);
        $query->shouldReceive('searchData')->once()->andReturn(collect([$ref]));
        $this->app->instance(\Yarm\Yarm\Services\ExportQueryWorkflowService::class, $query);
        view()->addNamespace('export-notes-test', dirname(__DIR__) . '/fixtures');
        $styles = \Mockery::mock(\Yarm\Yarm\Services\CitationStyleRegistry::class);
        $styles->shouldReceive('resolve')->with('notes-test')->once()->andReturn('export-notes-test::export-notes');
        $this->app->instance(\Yarm\Yarm\Services\CitationStyleRegistry::class, $styles);
        $writer = \Mockery::mock(\Yarm\Yarm\Services\DocumentWritingService::class);
        $writer->shouldReceive('fromHtml')->once()->withArgs(function ($html, $format, $browser) {
            $this->assertSame('pdf', $format);
            $this->assertFalse($browser);
            $this->assertStringContainsString('Public note.', $html);
            $this->assertStringNotContainsString('YARM_IMPORTER_NOTE', $html);
            $this->assertStringNotContainsString('Internal correction', $html);
            $this->assertStringNotContainsString('Auto-check failed:', $html);
            return true;
        })->andReturn(response('PDF output'));
        $this->app->instance(\Yarm\Yarm\Services\DocumentWritingService::class, $writer);
        $controller = new ExportController;
        $response = $controller->export(new Request(['export_as' => 'pdf', 'group' => '', 'cit_format' => 'notes-test']));
        $this->assertSame('PDF output', $response->getContent());
        $this->assertSame($stored, $ref->notes);
    }

    public function test_ris_export_keeps_bibliographic_notes_and_excludes_internal_notes_without_mutation(): void
    {
        $original = new ExportNoteFixtureRef;
        $original->notes = "Bibliographic note before.\n\n".ImportNoteService::START_MARKER."\nImporter actions during import\n- Internal correction\n".ImportNoteService::END_MARKER."\n\nBibliographic note after.\n\nAuto-check failed: internal failure";
        $original->updated_at = now();
        $stored = $original->notes;
        $query = \Mockery::mock(\Yarm\Yarm\Services\ExportQueryWorkflowService::class);
        $query->shouldReceive('searchData')->once()->andReturn(collect([$original]));
        $this->app->instance(\Yarm\Yarm\Services\ExportQueryWorkflowService::class, $query);
        $controller = new ExportController;
        $response = $controller->export(new Request(['export_as' => 'ris', 'group' => '']));
        $this->assertSame(200, $response->getStatusCode());
        $ris = $response->getContent();
        $this->assertStringContainsString('N1  - ', $ris);
        $this->assertStringContainsString('Bibliographic note before.', $ris);
        $this->assertStringContainsString('Bibliographic note after.', $ris);
        $this->assertStringNotContainsString('YARM_IMPORTER_NOTE', $ris);
        $this->assertStringNotContainsString('Internal correction', $ris);
        $this->assertStringNotContainsString('Auto-check failed:', $ris);
        $this->assertSame($stored, $original->notes);
    }

    public function test_export_copy_preserves_unmarked_notes_and_removes_internal_only_notes(): void
    {
        $service = new ImportNoteService;
        $ref = new Ref;
        foreach ([null, '', "  Ordinary notes\n"] as $notes) {
            $ref->notes = $notes;
            $copy = $service->prepareForExport($ref);
            $this->assertNotSame($ref, $copy);
            $this->assertSame($notes, $copy->notes);
            $this->assertSame($notes, $ref->notes);
        }
        $ref->notes = ImportNoteService::START_MARKER."\nOnly internal\n".ImportNoteService::END_MARKER;
        $this->assertSame('', $service->prepareForExport($ref)->notes);
        $this->assertStringContainsString('Only internal', $ref->notes);
    }

    public function test_json_export_filters_notes_and_citation_without_changing_the_original(): void
    {
        $ref = new ExportNoteFixtureRef;
        $ref->notes = 'Public note.'."\n".ImportNoteService::START_MARKER."\nInternal\n".ImportNoteService::END_MARKER;
        $ref->updated_at = now();
        $stored = $ref->notes;
        $query = \Mockery::mock(\Yarm\Yarm\Services\ExportQueryWorkflowService::class);
        $query->shouldReceive('searchData')->once()->andReturn(collect([$ref]));
        $this->app->instance(\Yarm\Yarm\Services\ExportQueryWorkflowService::class, $query);
        $controller = new class extends ExportController {
            public function makeAndReformatRecord($record, $type, $formatCitation) { return $record->notes; }
        };
        $response = $controller->export(new Request(['export_as' => 'json', 'group' => '']));
        $data = $response->getData(true);
        $this->assertSame('Public note.', $data[0]['notes']);
        $this->assertSame('Public note.', $data[0]['HTMLCIT']);
        $this->assertSame($stored, $ref->notes);
    }

    public function test_api_mods_excludes_internal_notes_and_preserves_bibliographic_notes(): void
    {
        config(['database.default' => 'export_notes', 'database.connections.export_notes' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        \Illuminate\Support\Facades\Schema::create('files', function ($table) { $table->id(); $table->integer('license_id'); $table->integer('ref_id'); });
        \Illuminate\Support\Facades\Schema::create('licenses', function ($table) { $table->id(); $table->string('name'); });
        \Illuminate\Support\Facades\Schema::create('roles', function ($table) { $table->id(); $table->string('name'); });
        \Illuminate\Support\Facades\DB::table('files')->insert(['id' => 1, 'license_id' => 2, 'ref_id' => 123]);
        \Illuminate\Support\Facades\DB::table('licenses')->insert(['id' => 2, 'name' => 'All rights reserved']);
        $ref = new ExportNoteFixtureRef;
        $ref->notes = 'Public note.'."\n".ImportNoteService::START_MARKER."\nInternal\n".ImportNoteService::END_MARKER;
        $ref->id = 123;
        $ref->updated_at = now();
        $stored = $ref->notes;
        $mods = app(\Yarm\Yarm\Services\ApiRefModsService::class)->convertToMods($ref, 1);
        $this->assertStringContainsString('Public note.', $mods);
        $this->assertStringNotContainsString('YARM_IMPORTER_NOTE', $mods);
        $this->assertStringNotContainsString('Internal', $mods);
        $this->assertSame($stored, $ref->notes);
    }
}

class ExportNoteFixtureRef extends Ref
{
    public function prepareDataset(bool $json = false, bool $convNote2HTML = false, bool $websiteOutput = false): array
    {
        return ['title' => 'Export regression', 'year' => '2026', 'notes' => $this->notes, 'updated_at' => $this->updated_at];
    }
}
