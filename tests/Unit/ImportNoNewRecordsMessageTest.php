<?php

namespace Yarm\Yarm\Tests\Unit;

use Illuminate\Http\Request;
use Tests\TestCase;
use Yarm\Yarm\Models\ImportRun;
use Yarm\Yarm\Services\ImportWorkflowService;

class ImportNoNewRecordsMessageTest extends TestCase
{
    private const NOTICE = 'No new records were imported.';

    private function detail(string $message): string
    {
        $directory = sys_get_temp_dir().'/yarm-import-layout-'.uniqid();
        mkdir($directory.'/layouts', 0777, true);
        file_put_contents($directory.'/layouts/app.blade.php', "@yield('content')");
        view()->prependNamespace('yarm', $directory);

        try {
            return view('yarm::ydbviews.import.run', ['importRun' => new ImportRun([
                'id' => 10, 'status' => 'completed', 'total' => 2, 'processed' => 2,
                'imported' => 0, 'updated' => 0, 'skipped' => 2, 'failed' => 0, 'message' => $message,
            ])])->render();
        } finally {
            unlink($directory.'/layouts/app.blade.php');
            rmdir($directory.'/layouts');
            rmdir($directory);
        }
    }

    public function test_duplicate_only_import_shows_the_notice_once_with_the_duplicate_counts(): void
    {
        config(['yarm.maximum_import' => 10, 'yarm-import.formats.accepted' => ['RIS'],
            'yarm-import.formats.convert_to_mods' => ['RIS']]);
        $request = Request::create('/import', 'POST', ['records' => "TY  - BOOK\nTI  - One\nER  -\nTY  - BOOK\nTI  - Two\nER  -\n"]);
        $request->setLaravelSession(app('session')->driver());
        app()->instance('request', $request);
        $result = app(ImportWorkflowService::class)->process($request, fn ($text) => $text, fn ($text) => $text,
            fn () => [], fn () => [[0, 1], 2, '10, 11', 0, 2, '', 0, 0]);

        $detail = $this->detail($result['message']);

        $this->assertSame(1, substr_count($detail, self::NOTICE));
        $this->assertStringContainsString('One or more selected records already exist.', $detail);
        $this->assertStringContainsString('2 Datasets already in DB', $detail);
        $this->assertStringContainsString("2 datasets present (ID('s) : 10, 11 )", $detail);
    }

    public function test_notice_is_still_shown_when_the_message_does_not_contain_it(): void
    {
        $detail = $this->detail('- 2 Datasets skipped because the title is missing');

        $this->assertSame(1, substr_count($detail, self::NOTICE));
        $this->assertStringContainsString('2 Datasets skipped because the title is missing', $detail);
    }
}
