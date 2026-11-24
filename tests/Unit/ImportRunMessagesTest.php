<?php

namespace Yarm\Yarm\Tests\Unit;

use Tests\TestCase;
use Yarm\Yarm\Models\ImportRun;

class ImportRunMessagesTest extends TestCase
{
    private function detail(array $attributes): string
    {
        $directory = sys_get_temp_dir().'/yarm-import-layout-'.uniqid();
        mkdir($directory.'/layouts', 0777, true);
        file_put_contents($directory.'/layouts/app.blade.php', "@yield('content')");
        view()->prependNamespace('yarm', $directory);

        try {
            return view('yarm::ydbviews.import.run', ['importRun' => new ImportRun($attributes + [
                'id' => 10, 'status' => 'completed', 'total' => 2, 'processed' => 2,
                'imported' => 0, 'updated' => 0, 'skipped' => 2, 'failed' => 0,
            ])])->render();
        } finally {
            unlink($directory.'/layouts/app.blade.php');
            rmdir($directory.'/layouts');
            rmdir($directory);
        }
    }

    public function test_queued_import_does_not_promise_that_it_starts_soon(): void
    {
        $detail = $this->detail(['status' => 'queued', 'processed' => 0, 'skipped' => 0]);

        $this->assertStringContainsString('The import is queued and waiting for a background worker.', $detail);
        $this->assertStringNotContainsString('will start shortly', $detail);
    }
}
