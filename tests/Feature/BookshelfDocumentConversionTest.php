<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Yarm\Tei\Services\TeiFileService;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Services\ExtensionRegistry;

class BookshelfDocumentConversionTest extends TestCase
{
    public function test_tei_html_word_odt_and_epub_outputs_retain_text_and_back_matter(): void
    {
        config(['filesystems.disks.document_conversion_test' => ['driver' => 'local', 'root' => storage_path('framework/testing/disks/document_conversion_test')],
            'yarm.uploads_disk' => 'document_conversion_test', 'yarm.storage_disk' => 'local', 'yarm.sys_name' => 'YARM']);
        Storage::fake('document_conversion_test');
        $disk = Storage::disk('document_conversion_test');
        $oldAppPath = app_path();
        $root = $disk->path('app');
        (require __DIR__.'/../fixtures/EpubTemplate.php')($root);
        $this->app->useAppPath($root);
        $html = '<html><body><p>Café &amp; Müller.</p><p>Last paragraph.</p><!--TEI back--><p>Back matter retained.</p></body></html>';
        $registry = new ExtensionRegistry;
        $registry->handle('document.convert-tei', fn ($r, $file) => (new TeiFileService)->convertXml2HtmlOrEpub($r, $file, fn () => $html));
        $this->app->instance(ExtensionRegistry::class, $registry);
        try {
            foreach (['html', 'word', 'odt', 'epub'] as $format) {
                $response = (new ExportController)->exportAs(new Request(['file' => 'article.xml', 'fileFormat' => 'TEI-xml', 'convFormat' => $format]));
                $this->assertSame(200, $response->getStatusCode(), $format);
                if ($format === 'html') {
                    $content = $response->getContent();
                } else {
                    $path = $disk->path('result.'.$format);
                    file_put_contents($path, $response->getContent());
                    $archive = new \ZipArchive;
                    $this->assertTrue($archive->open($path));
                    $entry = ['word' => 'word/document.xml', 'odt' => 'content.xml', 'epub' => 'OEBPS/Text/Section0001.xhtml'][$format];
                    $content = $archive->getFromName($entry);
                    $archive->close();
                }
                $this->assertStringContainsString('Café', $content);
                $this->assertStringContainsString('Last paragraph.', $content);
                $this->assertStringContainsString('Back matter retained.', $content);
                if ($format === 'epub') {
                    $this->assertSame('application/epub+zip', $response->headers->get('Content-Type'));
                }
            }
        } finally {
            $this->app->useAppPath($oldAppPath);
        }
    }

    public function test_missing_archive_conversion_returns_an_error_without_a_download(): void
    {
        $registry = new ExtensionRegistry;
        $registry->handle('document.convert-archive', function () {
            throw new \RuntimeException('No extracted TEI.');
        });
        $this->app->instance(ExtensionRegistry::class, $registry);
        $response = (new ExportController)->exportAs(new Request(['file' => 'missing.zip', 'fileFormat' => 'zip', 'convFormat' => 'word']));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertFalse($response->headers->has('Content-Disposition'));
        $this->assertSame('Error: Conversion failed!',session('alert-danger'));
    }
}
