<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FreshFileSchemaTest extends TestCase
{
    private string $previousConnection;
    private const CONNECTION = 'fresh_file_schema_test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousConnection = DB::getDefaultConnection();
        config(['database.connections.'.self::CONNECTION => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge(self::CONNECTION);
        DB::setDefaultConnection(self::CONNECTION);
        require_once __DIR__.'/../../src/database/migrations/2020_01_25_150939_create_files_table.php';
    }

    protected function tearDown(): void
    {
        DB::disconnect(self::CONNECTION);
        DB::setDefaultConnection($this->previousConnection);
        DB::purge(self::CONNECTION);
        parent::tearDown();
    }

    public function test_fresh_files_keep_core_fields_without_repository_state(): void
    {
        (new \CreateFilesTable())->up();

        foreach (['r4phaidra', 'phaidra_status', 'phaidra_error'] as $column) {
            $this->assertFalse(Schema::hasColumn('files', $column), $column);
        }
        foreach (['ref_id', 'license_id', 'name', 'comment', 'tei', 'readable', 'esearch'] as $column) {
            $this->assertTrue(Schema::hasColumn('files', $column), $column);
        }

        $id = DB::table('files')->insertGetId([
            'ref_id' => 123, 'license_id' => 16, 'name' => 'example.xml',
        ]);
        $file = DB::table('files')->find($id);
        $this->assertSame('example.xml', $file->name);
        $this->assertSame(16, (int) $file->license_id);
        $this->assertSame(0, (int) $file->tei);
        $this->assertSame('yes', $file->readable);
        $this->assertSame('no', $file->esearch);
    }

    public function test_existing_legacy_table_is_not_altered_by_creation_migration(): void
    {
        Schema::create('files', function ($table): void {
            $table->increments('id');
            $table->integer('r4phaidra');
            $table->integer('phaidra_status');
            $table->string('phaidra_error')->nullable();
        });
        DB::table('files')->insert([
            'id' => 1, 'r4phaidra' => 1, 'phaidra_status' => 3,
            'phaidra_error' => 'retained evidence',
        ]);

        (new \CreateFilesTable())->up();

        $file = DB::table('files')->find(1);
        $this->assertSame(1, (int) $file->r4phaidra);
        $this->assertSame(3, (int) $file->phaidra_status);
        $this->assertSame('retained evidence', $file->phaidra_error);
        $this->assertSame(1, DB::table('files')->count());
    }
}
