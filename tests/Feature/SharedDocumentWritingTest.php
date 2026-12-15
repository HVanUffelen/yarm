<?php

namespace Yarm\Yarm\Tests\Feature;

use Smalot\PdfParser\Parser;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Models\Ref;

class SharedDocumentWritingTest extends TestCase
{
    public function test_pdf_export_preserves_multilingual_text_across_pages(): void
    {
        $body = '<h1>Café Müller — Καλημέρα — Привет</h1>';
        $body .= '<p><strong>Bold credit</strong> — <em>Italic title</em></p>';
        for ($i = 1; $i <= 95; $i++) {
            $body .= '<p>Bibliographic entry '.$i.' — Épîtres et évangiles</p>';
        }

        $response = app(\Yarm\Yarm\Services\DocumentWritingService::class)->fromHtml($body, 'pdf');
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $pdf = (new Parser)->parseContent($response->getContent());
        $pages = $pdf->getPages();
        $this->assertGreaterThan(1, count($pages));
        $this->assertStringContainsString('Café Müller', $pages[0]->getText());
        $this->assertStringContainsString('Καλημέρα', $pages[0]->getText());
        $this->assertStringContainsString('Привет', $pages[0]->getText());
        $this->assertStringContainsString('Bold credit', $pages[0]->getText());
        $this->assertStringContainsString('Italic title', $pages[0]->getText());
        $this->assertStringContainsString('Bibliographic entry 95', $pages[array_key_last($pages)]->getText());
    }

    private function controller(): ExportController
    {
        return new class extends ExportController
        {
            public function makeAndReformatRecord($record, $type, $formatCitation)
            {
                return '<p>Reference #'.$record->id.': Café &amp; Müller.</p>';
            }
        };
    }

    private function records(): array
    {
        $a = new Ref;
        $a->id = 101;
        $b = new Ref;
        $b->id = 102;

        return [$a, $b];
    }

    public function test_bibliographic_exports_use_the_shared_writer_without_bookshelf(): void
    {
        config(['bookshelf.bookshelf_present' => false]);
        $method = new \ReflectionMethod(ExportController::class, 'buildAndExportDiffFormats');
        foreach (['pdf', 'word', 'odt', 'html'] as $format) {
            $response = $method->invoke($this->controller(), $this->records(), $format, 'yarm', false);
            $this->assertSame(200, $response->getStatusCode());
            $content = $response->getContent();
            if ($format === 'pdf') {
                $this->assertSame('inline; filename="pdf_export.pdf"', $response->headers->get('Content-Disposition'));
                $content = (new Parser)->parseContent($content)->getText();
            } elseif (in_array($format, ['word', 'odt'], true)) {
                $path = tempnam(sys_get_temp_dir(), 'shared_writer_test_');
                try {
                    file_put_contents($path, $content);
                    $zip = new \ZipArchive;
                    $this->assertTrue($zip->open($path));
                    $content = $zip->getFromName($format === 'word' ? 'word/document.xml' : 'content.xml');
                    $zip->close();
                    $doc = new \DOMDocument;
                    $this->assertTrue($doc->loadXML($content));
                    $content = $doc->textContent;
                } finally {
                    unlink($path);
                }
            }
            $this->assertStringContainsString('Reference #101: Café', $content);
            $this->assertStringContainsString('Reference #102: Café', $content);
            if ($format === 'html') {
                $this->assertStringContainsString('#YARM-ID = 101#', $content);
                $this->assertStringContainsString('#YARM-ID = 102#', $content);
            }
        }
    }

    public function test_pdf_exports_do_not_reuse_previous_citations(): void
    {
        $method = new \ReflectionMethod(ExportController::class, 'buildAndExportPdf');
        $records = $this->records();
        $controller = $this->controller();
        $method->invoke($controller, [$records[0]], 'yarm');
        $response = $method->invoke($controller, [$records[1]], 'yarm');
        $pdf = (new Parser)->parseContent($response->getContent());
        $this->assertCount(1, $pdf->getPages());
        $this->assertStringContainsString('Reference #102', $pdf->getText());
        $this->assertStringNotContainsString('Reference #101',$pdf->getText());
    }
}
