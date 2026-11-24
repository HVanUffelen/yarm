<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Yarm\Yarm\Services\RefWritePreparationService;

class CreateStatusDefaultTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'create_status', 'database.connections.create_status' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('create_status');
        Schema::create('statuses', function ($table) {
            $table->id();
            $table->string('name');
        });
        DB::table('statuses')->insert([
            ['id' => 42, 'name' => 'Checked'],
            ['id' => 73, 'name' => 'Imported'],
        ]);
    }

    public function test_missing_and_invalid_statuses_default_to_the_actual_checked_id(): void
    {
        foreach ([[], ['status_id' => null], ['status_id' => ''], ['status_id' => 0],
            ['status_id' => -1], ['status_id' => 999], ['status_id' => 'invalid'],
            ['status_id' => []], ['status_id' => true], ['status_id' => 73.5]] as $input) {
            $request = new Request($input);
            app(RefWritePreparationService::class)->normalizeCreateStatus($request);
            $this->assertSame(42, $request->input('status_id'));
        }
    }

    public function test_valid_status_choices_are_preserved(): void
    {
        foreach ([42, '42', 73, '73'] as $status) {
            $request = new Request(['status_id' => $status]);
            app(RefWritePreparationService::class)->normalizeCreateStatus($request);
            $this->assertSame($status, $request->input('status_id'));
        }
    }

    public function test_missing_checked_reference_data_blocks_the_fallback(): void
    {
        DB::table('statuses')->where('id', 42)->delete();
        try {
            app(RefWritePreparationService::class)->normalizeCreateStatus(new Request);
            $this->fail('A missing default status must prevent saving.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('status_id', $error->errors());
        }
        $request = new Request(['status_id' => 73]);
        app(RefWritePreparationService::class)->normalizeCreateStatus($request);
        $this->assertSame(73, $request->input('status_id'));
    }
}
