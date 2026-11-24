<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Services\ImportPersistenceService;

class ImportMissingTitleTest extends TestCase
{
    public function test_import_rejects_a_record_whose_prepared_title_is_empty(): void
    {
        DB::shouldReceive('beginTransaction')->once();
        DB::shouldReceive('getConnections')->andReturn([]);
        DB::shouldReceive('rollBack')->once();
        DB::shouldReceive('commit')->never();

        $service = app(ImportPersistenceService::class);
        $unexpected = static fn () => throw new \RuntimeException('Import continued after title validation.');

        $result = $service->importData(
            ['title' => "\u{00A0}"],
            '',
            fn () => [(object) ['title' => "\u{00A0}"], new Request()],
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected
        );

        $this->assertSame(ImportPersistenceService::SKIPPED_MISSING_TITLE, $result);
    }

    public function test_missing_title_is_counted_as_skipped_and_retained_for_download(): void
    {
        $service = app(ImportPersistenceService::class);
        $request = new Request(['datasource' => '']);

        $result = $service->writeDataToDB(
            [['title' => '', 'source_library' => 'example']],
            $request,
            0,
            1,
            fn () => ImportPersistenceService::SKIPPED_MISSING_TITLE,
            fn () => ''
        );

        $this->assertSame([0], $result[0]);
        $this->assertSame(0, $result[4]);
        $this->assertSame(0, $result[6]);
        $this->assertSame(1, $result[7]);
    }
}
