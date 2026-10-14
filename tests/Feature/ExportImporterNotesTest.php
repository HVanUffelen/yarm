<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ImportNoteService;

class ExportImporterNotesTest extends TestCase
{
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
        \Illuminate\Support\Facades\Schema::create('files', function ($table) { $table->id(); $table->integer('license_id'); });
        \Illuminate\Support\Facades\Schema::create('licenses', function ($table) { $table->id(); $table->string('name'); });
        \Illuminate\Support\Facades\Schema::create('roles', function ($table) { $table->id(); $table->string('name'); });
        \Illuminate\Support\Facades\DB::table('files')->insert(['id' => 1, 'license_id' => 2]);
        \Illuminate\Support\Facades\DB::table('licenses')->insert(['id' => 2, 'name' => 'All rights reserved']);
        $ref = new ExportNoteFixtureRef;
        $ref->notes = 'Public note.'."\n".ImportNoteService::START_MARKER."\nInternal\n".ImportNoteService::END_MARKER;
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
