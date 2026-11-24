<?php

namespace Yarm\Yarm\Tests\Unit;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Models\ImportRun;
use Yarm\Yarm\Services\ImportWorkflowService;

class ImportResultPresentationTest extends TestCase
{
    private function request(): Request
    {
        config(['yarm.maximum_import' => 10, 'yarm-import.formats.accepted' => ['RIS'],
            'yarm-import.formats.convert_to_mods' => ['RIS']]);
        $request = Request::create('/import', 'POST', ['records' => "TY  - BOOK\nTI  - One\nER  -\nTY  - BOOK\nTI  - Two\nER  -\n"]);
        $request->setLaravelSession(app('session')->driver());
        app()->instance('request', $request);
        return $request;
    }

    public function test_duplicate_only_result_and_foreground_flash_are_warnings_without_database_writes(): void
    {
        DB::shouldReceive('connection')->never();
        DB::shouldReceive('getConnections')->andReturn([]);
        $service = app(ImportWorkflowService::class);
        $request = $this->request();
        $write = fn () => [[0, 1], 2, '10, 11', 0, 2, '', 0, 0];
        $result = $service->process($request, fn ($text) => $text, fn ($text) => $text, fn () => [], $write);
        $this->assertTrue($result['success']);
        $this->assertSame('warning', $result['alert']);
        $this->assertSame(0, $result['imported']);
        $this->assertSame(0, $result['failed']);
        $this->assertFalse($result['single_ref_redirect']);
        $this->assertStringContainsString('No new records were imported.', $result['message']);
        $service->handle($request, fn ($text) => $text, fn ($text) => $text, fn () => [], $write,
            fn () => throw new \RuntimeException('Duplicate import must not redirect to an imported record.'));
        $this->assertTrue(session()->has('alert-warning'));
        $this->assertFalse(session()->has('success'));
        $this->assertFalse(session()->has('alert-danger'));
    }

    public function test_new_and_mixed_imports_remain_successful_and_errors_remain_failures(): void
    {
        $request = $this->request();
        $service = app(ImportWorkflowService::class);
        foreach ([[[], 0, '', 0, 2, '', 0, 0], [[0], 1, '10', 0, 2, '', 0, 0]] as $counts) {
            $result = $service->process($request, fn ($text) => $text, fn ($text) => $text, fn () => [], fn () => $counts);
            $this->assertSame('success', $result['alert']);
            $this->assertGreaterThan(0, $result['imported']);
        }
        $result = $service->process($request, fn ($text) => $text, fn ($text) => $text, fn () => [],
            fn () => [[], 0, '', 0, 0, 'Error: persistence failed', 0, 0]);
        $this->assertFalse($result['success']);
        $this->assertSame('danger', $result['alert']);
    }

    public function test_committed_import_with_pending_lod_is_reported_as_imported(): void
    {
        $service = app(ImportWorkflowService::class);
        $result = $service->process($this->request(), fn ($text) => $text, fn ($text) => $text,
            fn () => [], fn () => [[], 0, '', 0, 2, '', 0, 0, [42]]);
        $this->assertTrue($result['success']);
        $this->assertSame(2, $result['imported']);
        $this->assertSame(0, $result['failed']);
        $this->assertStringContainsString('Record imported; LOD synchronization pending.', $result['message']);
    }

    public function test_background_detail_and_history_show_warning_success_and_failure_distinctly(): void
    {
        DB::shouldReceive('connection')->never();
        DB::shouldReceive('getConnections')->andReturn([]);
        $this->request();
        $directory = sys_get_temp_dir().'/yarm-import-layout-'.uniqid();
        mkdir($directory.'/layouts', 0777, true);
        file_put_contents($directory.'/layouts/app.blade.php', "@yield('content')");
        view()->prependNamespace('yarm', $directory);
        try {
            foreach ([['completed', 0, 2, 0, 'warning'], ['completed', 1, 1, 0, 'success'],
                ['failed', 0, 2, 1, 'danger'], ['running', 0, 2, 0, 'info']] as [$status, $imported, $skipped, $failed, $color]) {
                $run = new ImportRun(['id' => 10, 'status' => $status, 'total' => 2, 'processed' => 2,
                    'imported' => $imported, 'updated' => 0, 'skipped' => $skipped, 'failed' => $failed,
                    'message' => 'Import summary', 'error' => $failed ? 'Actual failure' : null]);
                $this->assertSame($color, $run->resultAlert());
                $detail = view('yarm::ydbviews.import.run', ['importRun' => $run])->render();
                $history = view('yarm::ydbviews.import.import', ['backgroundImportsAvailable' => true,
                    'recentImportRuns' => collect([$run])])->render();
                $this->assertStringContainsString('alert-'.$color, $detail);
                $this->assertStringContainsString('text-'.$color, $history);
                if ($color === 'warning') {
                    $this->assertStringContainsString('No new records were imported.', $detail);
                    $this->assertStringContainsString('No new records were imported.', $history);
                }
            }
        } finally {
            unlink($directory.'/layouts/app.blade.php');
            rmdir($directory.'/layouts');
            rmdir($directory);
        }
    }
}
