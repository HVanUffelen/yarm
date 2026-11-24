<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\FileController;

class UploadFilenameSecurityTest extends TestCase
{
    public function test_author_metadata_cannot_create_path_segments(): void
    {
        foreach (['../../escape', '..\\..\\escape', '/absolute', "name\0\n", 'C:\\escape', '...', str_repeat('A', 1000)] as $author) {
            $path = FileController::createFilename($author, 7, 9, 'txt');
            $this->assertCount(2, explode('/', $path));
            $this->assertStringNotContainsString('\\', $path);
            $this->assertStringNotContainsString(':', $path);
            $this->assertSame(0, preg_match('/\p{C}/u', $path));
            $this->assertNotContains('..', explode('/', $path));
            $this->assertLessThan(300, strlen($path));
        }
    }

    public function test_unsafe_zip_upload_is_rejected_before_storage_write(): void
    {
        config(['yarm.uploads_disk' => 'unsafe_upload', 'yarm.storage_disk' => 'unsafe_upload', 'yarm.uploads_root' => 'uploads']);
        \Illuminate\Support\Facades\Storage::fake('unsafe_upload');
        $temp = tempnam(sys_get_temp_dir(), 'yarm_zip_test_');
        try {
            $zip = new \ZipArchive; $zip->open($temp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            $zip->addFromString('tei.xml', 'TEXT'); $zip->addFromString('../escape.txt', 'ATTACK'); $zip->close();
            $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent('archive.zip', file_get_contents($temp));
            try { FileController::addFileToStorage($upload, 'author/1_1.zip', 1); $this->fail('Unsafe upload accepted.'); }
            catch (\Illuminate\Validation\ValidationException $e) { $this->assertArrayHasKey('file', $e->errors()); }
            $this->assertSame([], FileController::uploadsStorage()->allFiles());
        } finally { unlink($temp); }
    }

    public function test_zip_header_updates_preserve_content_without_shared_extraction(): void
    {
        config(['yarm.uploads_disk' => 'zip_header', 'yarm.storage_disk' => 'zip_header', 'yarm.uploads_root' => 'uploads']);
        \Illuminate\Support\Facades\Storage::fake('zip_header');
        $disk = FileController::uploadsStorage(); $disk->makeDirectory('uploads');
        $disk->put('header.xml', '<teiHeader><fileDesc><titleStmt><title>CHANGED_HEADER</title></titleStmt></fileDesc></teiHeader>');
        $registry = new \Yarm\Yarm\Services\ExtensionRegistry;
        $registry->handle('document.xml-header-template', fn () => $disk->path('header.xml'));
        $this->app->instance(\Yarm\Yarm\Services\ExtensionRegistry::class, $registry);
        $zip = new \ZipArchive; $zip->open($disk->path('uploads/source.zip'), \ZipArchive::CREATE);
        $zip->addFromString('tei.xml', '<TEI xmlns="http://www.tei-c.org/ns/1.0"><teiHeader><fileDesc/></teiHeader><text><body><p>CONTENT_SENTINEL</p></body></text></TEI>');
        $zip->addFromString('media/image.png', 'IMAGE_BYTES'); $zip->close();
        $method = new \ReflectionMethod(FileController::class, 'addNewTeiHeader');
        $this->assertTrue($method->invoke(null, 'zip', null, 'source.zip', 1));
        $zip->open($disk->path('uploads/source.zip'), \ZipArchive::RDONLY);
        $this->assertStringContainsString('CHANGED_HEADER', $zip->getFromName('tei.xml'));
        $this->assertStringContainsString('<text><body><p>CONTENT_SENTINEL</p></body></text>', $zip->getFromName('tei.xml'));
        $this->assertSame('IMAGE_BYTES', $zip->getFromName('media/image.png')); $zip->close();
        $this->assertSame([], $disk->allFiles('uploads/unzipped'));
    }
}
