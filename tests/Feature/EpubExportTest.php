<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Yarm\Tei\Services\TeiFileService;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Services\EpubExportService;
use Yarm\Yarm\Services\ExtensionRegistry;

class EpubExportTest extends TestCase
{
    private string $oldAppPath;

    private $disk;

    protected function setUp(): void
    {
        parent::setUp();
        config(['filesystems.disks.epub_export_test' => ['driver' => 'local', 'root' => storage_path('framework/testing/disks/epub_export_test')],
            'yarm.uploads_disk' => 'epub_export_test', 'yarm.storage_disk' => 'local', 'yarm.sys_name' => 'YARM']);
        Storage::fake('epub_export_test');
        $this->disk = Storage::disk('epub_export_test');
        $this->oldAppPath = app_path();
        $root = $this->disk->path('app');
        (require __DIR__.'/../fixtures/EpubTemplate.php')($root);
        $this->app->useAppPath($root);
        $this->disk->put('unzipped/book/tei.xml', '<TEI/>');
        $this->disk->put('unzipped/book/media/test image.png', file_get_contents($root.'/Includes/epub/yarm_cover4epub.png'));
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        $this->app->useAppPath($this->oldAppPath);
        parent::tearDown();
    }

    private function archive($response): \ZipArchive
    {
        $this->assertSame(200, $response->getStatusCode());
        $path = $this->disk->path('result-'.uniqid().'.epub');
        file_put_contents($path, $response->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));

        return $zip;
    }

    public function test_local_images_metadata_cover_case_and_uncompressed_first_mimetype(): void
    {
        $before = hash_file('sha256', $this->disk->path('unzipped/book/media/test image.png'));
        $html = '<html lang="de"><head><title>Café &amp; Bilder</title></head><body><p>Text</p><img src="media/test%20image.png"/></body></html>';
        $response = (new EpubExportService)->export($html, '/unzipped/book/tei.xml');
        $this->assertSame('application/epub+zip', $response->headers->get('Content-Type'));
        $zip = $this->archive($response);
        $this->assertSame('mimetype', $zip->getNameIndex(0));
        $this->assertSame(\ZipArchive::CM_STORE, $zip->statIndex(0)['comp_method']);
        $this->assertNotFalse($zip->locateName('OEBPS/Images/cover4epub.png'));
        $this->assertFalse($zip->locateName('OEBPS/images/cover4epub.png'));
        $opf = new \DOMDocument;
        $this->assertTrue($opf->loadXML($zip->getFromName('OEBPS/content.opf')));
        $xp = new \DOMXPath($opf);
        $xp->registerNamespace('o', 'http://www.idpf.org/2007/opf');
        $xp->registerNamespace('dc', 'http://purl.org/dc/elements/1.1/');
        $this->assertSame('Café & Bilder', $xp->evaluate('string(//dc:title)'));
        $this->assertSame('de', $xp->evaluate('string(//dc:language)'));
        $asset = $xp->evaluate('string(//o:item[starts-with(@id,"asset-")]/@href)');
        $this->assertSame($before, hash('sha256', $zip->getFromName('OEBPS/'.$asset)));
        $this->assertStringContainsString('../'.$asset, $zip->getFromName('OEBPS/Text/Section0001.xhtml'));
        $this->assertStringContainsString('alt=""', $zip->getFromName('OEBPS/Text/Section0001.xhtml'));
        $this->assertStringContainsString($xp->evaluate('string(//dc:identifier)'), $zip->getFromName('OEBPS/toc.ncx'));
        $zip->close();
        $this->assertSame($before, hash_file('sha256', $this->disk->path('unzipped/book/media/test image.png')));
        Http::assertNothingSent();
    }

    public function test_duplicate_local_and_data_images_are_embedded_once(): void
    {
        $data = base64_encode($this->disk->get('unzipped/book/media/test image.png'));
        $zip = $this->archive((new EpubExportService)->export('<html><body><img src="media/test%20image.png" alt="one"/><img src="data:image/png;base64,'.$data.'" alt="two"/></body></html>', 'book.zip'));
        $opf = $zip->getFromName('OEBPS/content.opf');
        $this->assertSame(1, substr_count($opf, 'id="asset-'));
        $this->assertSame(2, substr_count($zip->getFromName('OEBPS/Text/Section0001.xhtml'), 'src="../Images/asset-'));
        $zip->close();
    }

    public function test_jpeg_and_gif_images_use_their_real_manifest_media_types(): void
    {
        if (!extension_loaded('gd')) { $this->markTestSkipped('GD is needed only to generate test images.'); }
        $image = imagecreatetruecolor(2, 2);
        try {
            foreach (['jpeg'=>'image/jpeg', 'gif'=>'image/gif'] as $format=>$mime) {
                ob_start();
                if ($format === 'jpeg') { imagejpeg($image); } else { imagegif($image); }
                $bytes = ob_get_clean();
                $zip = $this->archive((new EpubExportService)->export('<html><body><img src="data:'.$mime.';base64,'.base64_encode($bytes).'"/></body></html>'));
                $this->assertStringContainsString('media-type="'.$mime.'"', $zip->getFromName('OEBPS/content.opf'));
                $doc = new \DOMDocument(); $doc->loadXML($zip->getFromName('OEBPS/Text/Section0001.xhtml'));
                $xp = new \DOMXPath($doc); $xp->registerNamespace('h', 'http://www.w3.org/1999/xhtml');
                $this->assertSame(1, $xp->query('/h:html/h:body/h:p/h:img')->length);
                $zip->close();
            }
        } finally { imagedestroy($image); }
    }

    public function test_missing_external_and_outside_images_fail_without_network_access(): void
    {
        $this->disk->put('private.png', $this->disk->get('unzipped/book/media/test image.png'));
        foreach (['https://images.test/a.png', 'file:///etc/passwd', '../../private.png', 'media/missing.png'] as $src) {
            try {
                (new EpubExportService)->export('<html><body><img src="'.$src.'"/></body></html>', '/unzipped/book/tei.xml');
                $this->fail('Invalid image accepted');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('image', strtolower($e->getMessage()));
            }
        }
        Http::assertNothingSent();
    }

    public function test_bookshelf_archive_path_packages_images_through_the_actual_export_controller(): void
    {
        $service = new class extends TeiFileService
        {
            public function convertXMLToHTML($file)
            {
                return '<html><body><p>Archive text</p><img src="media/test%20image.png"/></body></html>';
            }
        };
        $registry = new ExtensionRegistry;
        $registry->handle('document.convert-archive', fn ($r, $file) => $service->getHtmlFromZip($r, $file));
        $this->app->instance(ExtensionRegistry::class, $registry);
        $response = (new ExportController)->exportAs(new Request(['file' => '/unzipped/book/tei.xml', 'fileFormat' => 'zip', 'convFormat' => 'epub']));
        $zip = $this->archive($response);
        $this->assertStringContainsString('src="../Images/asset-', $zip->getFromName('OEBPS/Text/Section0001.xhtml'));
        $this->assertStringContainsString('Archive text', $zip->getFromName('OEBPS/Text/Section0001.xhtml'));
        $zip->close();
    }

    public function test_repeated_exports_have_distinct_identifiers_without_changing_the_template(): void
    {
        $hash = hash_file('sha256', app_path('Includes/epub/yarm.epub'));
        $ids = [];
        foreach ([1, 2] as $i) {
            $zip = $this->archive((new EpubExportService)->export('<html><body><p>Export '.$i.'</p></body></html>'));
            $doc = new \DOMDocument;
            $doc->loadXML($zip->getFromName('OEBPS/content.opf'));
            $ids[] = $doc->getElementsByTagNameNS('http://purl.org/dc/elements/1.1/', 'identifier')->item(0)->textContent;
            $zip->close();
        }
        $this->assertNotSame($ids[0],$ids[1]);
        $this->assertSame($hash,hash_file('sha256',app_path('Includes/epub/yarm.epub')));
    }
}
