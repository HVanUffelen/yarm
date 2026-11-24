<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Models\ImportRun;
use Yarm\Yarm\Services\ImportRunService;

class ImportRunHistoryTest extends TestCase
{
    private string $previousConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousConnection = DB::getDefaultConnection();
        config(['database.connections.import_history' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::setDefaultConnection('import_history');
        (require __DIR__.'/../../src/database/migrations/2026_05_27_000003_create_yarm_import_runs_table.php')->up();
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->previousConnection);
        DB::purge('import_history');
        parent::tearDown();
    }

    private function login(bool $admin): void
    {
        $user = \Mockery::mock();
        $user->shouldReceive('can')->with('admin')->andReturn($admin);
        Auth::shouldReceive('check')->andReturn(true);
        Auth::shouldReceive('user')->andReturn($user);
        Auth::shouldReceive('id')->andReturn(2);
    }

    public function test_history_excludes_large_content_and_preserves_alerts_and_full_record(): void
    {
        $this->login(true);
        $input = str_repeat('BNTL source XML ', 700000);
        $run = ImportRun::create([
            'type' => 'yarm', 'user_id' => 2, 'status' => 'completed', 'input' => $input,
            'payload' => ['selection' => '1-500'], 'skipped_records' => 'original skipped record',
            'failed_records' => ['original failure'], 'total' => 500, 'processed' => 500,
            'imported' => 499, 'skipped' => 1, 'error' => 'Preserved error evidence',
        ]);

        $summary = app(ImportRunService::class)->recent('yarm')->sole();
        $this->assertSame($run->id, $summary->id);
        $this->assertSame(500, $summary->processed);
        $this->assertSame('danger', $summary->resultAlert());
        foreach (['input', 'payload', 'skipped_records', 'failed_records', 'message'] as $field) {
            $this->assertArrayNotHasKey($field, $summary->getAttributes());
        }
        $this->assertLessThan(1024, strlen(json_encode($summary)));
        $stored = ImportRun::findOrFail($run->id);
        $this->assertSame($input, $stored->input);
        $this->assertSame('original skipped record', $stored->skipped_records);
        $this->assertSame('Preserved error evidence', $stored->error);
    }

    public function test_history_keeps_owner_type_order_limit_and_warning_behavior(): void
    {
        $this->login(false);
        foreach ([[2, 'yarm'], [3, 'yarm'], [2, 'other'], [2, 'yarm']] as [$owner, $type]) {
            ImportRun::create(['type' => $type, 'user_id' => $owner, 'input' => 'source',
                'status' => 'completed', 'skipped' => 1]);
        }
        $runs = app(ImportRunService::class)->recent('yarm');
        $this->assertSame([4, 1], $runs->pluck('id')->all());
        $this->assertSame('warning', $runs->first()->resultAlert());
        $this->assertSame([4], app(ImportRunService::class)->recent('yarm', 1)->pluck('id')->all());
    }
}
