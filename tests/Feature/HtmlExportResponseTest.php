<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Models\Ref;

class HtmlExportResponseTest extends TestCase
{
    public function test_html_browser_output_has_a_renderable_content_type_without_attachment(): void
    {
        $response = $this->htmlResponse(true);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/html; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertFalse($response->headers->has('Content-Disposition'));
        $this->assertStringContainsString('Browser export example', $response->getContent());
    }

    public function test_html_download_still_has_an_attachment_header(): void
    {
        $response = $this->htmlResponse(false);
        $this->assertSame('text/html; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertSame('attachment; filename="html_export.html"', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Browser export example', $response->getContent());
    }

    private function htmlResponse(bool $browser)
    {
        $controller = new class extends ExportController {
            public function makeAndReformatRecord($record, $type, $formatCitation)
            {
                return '<p>Browser export example</p>';
            }
        };
        $record = new Ref;
        $record->id = 123;
        $method = new \ReflectionMethod(ExportController::class, 'buildAndExportDiffFormats');

        return $method->invoke($controller, [$record], 'html', 'YARM', $browser);
    }
}
