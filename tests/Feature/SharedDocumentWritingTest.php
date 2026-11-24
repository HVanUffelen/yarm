<?php

namespace Yarm\Yarm\Tests\Feature;

use Smalot\PdfParser\Parser;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Models\Ref;

class SharedDocumentWritingTest extends TestCase
{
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
