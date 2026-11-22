<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ImportDuplicateCheckService;
use Yarm\Yarm\Services\ImportProfileService;

class ImportDuplicateCheckServiceTest extends TestCase
{
    public function test_duplicate_checks_use_portable_case_sensitive_like_queries_on_sqlite(): void
    {
        $originalDefault = config('database.default');
        $connection = 'import-duplicate-sqlite';

        config([
            'database.default' => $connection,
            "database.connections.{$connection}" => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'yarm-import.duplicate_check.source_library_id_patterns' => [[
                'contains' => 'Faya Lobi',
                'patterns' => ['/ID-(\d+)/'],
            ]],
        ]);

        DB::purge($connection);

        try {
            Schema::connection($connection)->create('refs', function (Blueprint $table): void {
                $table->id();
                $table->string('source_library')->nullable();
                $table->string('hash')->nullable();
                $table->string('title')->nullable();
                $table->string('container')->nullable();
                $table->integer('year')->nullable();
                $table->integer('edition')->nullable();
                $table->unsignedBigInteger('language_source_id')->nullable();
                $table->unsignedBigInteger('language_target_id')->nullable();
            });

            DB::connection($connection)->table('refs')->insert([
                'source_library' => 'Faya Lobi ID-42',
                'hash' => 'stored-hash',
                'title' => 'Faya Lobi',
                'container' => null,
                'year' => 2026,
                'edition' => 1,
                'language_source_id' => 1,
                'language_target_id' => 2,
            ]);

            $profiles = Mockery::mock(ImportProfileService::class);
            $profiles->shouldReceive('all')->andReturn([]);
            $profiles->shouldReceive('profileForSource')
                ->with('Faya Lobi ID-42')
                ->andReturn(['source_library' => 'Faya Lobi']);

            $incoming = new Ref();
            $incoming->forceFill([
                'source_library' => 'Faya Lobi ID-42',
                'hash' => 'incoming-hash',
                'title' => 'Faya Lobi',
                'container' => null,
                'year' => 2026,
                'edition' => 1,
                'language_source_id' => 1,
                'language_target_id' => 2,
            ]);

            $matches = (new ImportDuplicateCheckService($profiles))->checkOnHashAndIds($incoming);

            $this->assertCount(1, $matches);
            $this->assertSame('Faya Lobi ID-42', $matches->first()->source_library);
        } finally {
            DB::purge($connection);
            config(['database.default' => $originalDefault]);
        }
    }
}
