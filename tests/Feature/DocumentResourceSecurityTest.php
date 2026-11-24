<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\DocumentResourcePolicy;
use Yarm\Yarm\Services\DocumentWritingService;

class DocumentResourceSecurityTest extends TestCase
{
    private string $directory;
    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/yarm_doc_security_'.bin2hex(random_bytes(8)); mkdir($this->directory, 0700);
        $image = imagecreatetruecolor(2, 2); imagepng($image, $this->directory.'/private.png'); imagedestroy($image);
    }
    protected function tearDown(): void { unlink($this->directory.'/private.png'); rmdir($this->directory); parent::tearDown(); }

    public function test_untrusted_images_and_active_resource_markup_are_removed(): void
    {
        $html = '<body><p>TEXT_SENTINEL</p><script src="http://127.0.0.1/script">BAD_SCRIPT</script><style>@import "http://127.0.0.1/style";</style>'
            .'<iframe src="file:///etc/passwd">BAD_FRAME</iframe><object data="file:///etc/passwd"></object><tcpdf method="IncludeJS"></tcpdf>'
            .'<img src="http://169.254.169.254/latest/meta-data/"><img src="file://'.$this->directory.'/private.png"><img src="'.$this->directory.'/private.png">'
            .'<img src="php://filter/resource=/etc/passwd"><p style="background-image:url(http://127.0.0.1/a);font-family:evil;color:red" onclick="evil()">SAFE_TEXT</p></body>';
        $policy = new DocumentResourcePolicy; $prepared = $policy->prepare($html);
        try {
            $this->assertStringContainsString('TEXT_SENTINEL', $prepared['body']);
            $this->assertStringContainsString('SAFE_TEXT', $prepared['body']);
            foreach (['<img','<script','<iframe','<style','<object','<tcpdf','127.0.0.1','169.254.169.254','php://','onclick','BAD_SCRIPT','BAD_FRAME','evil'] as $bad) {
                $this->assertStringNotContainsString($bad, $prepared['body']);
            }
            $this->assertStringContainsString('color:red', $prepared['body']);
            $this->assertSame([], $prepared['files']);
        } finally { $policy->release($prepared); }
    }

    public function test_trusted_raster_is_staged_and_untrusted_siblings_are_not_read(): void
    {
        $policy = new DocumentResourcePolicy;
        $prepared = $policy->prepare('<body><img src="private.png"><img src="../../etc/passwd"></body>', [$this->directory]);
        $this->assertCount(1, $prepared['files']); $staged = $prepared['files'][0];
        $this->assertFileExists($staged); $this->assertSame(file_get_contents($this->directory.'/private.png'), file_get_contents($staged));
        $policy->release($prepared); $this->assertFileDoesNotExist($staged);
    }

    public function test_word_writer_never_embeds_an_unapproved_local_image(): void
    {
        foreach ([[], [$this->directory]] as $roots) {
            $response = app(DocumentWritingService::class)->fromHtml('<body><p>CONTENT</p><img src="'.$this->directory.'/private.png"></body>', 'word', false, $roots);
            $file = tempnam(sys_get_temp_dir(), 'yarm_docx_test_');
            try {
                file_put_contents($file, $response->getContent()); $zip = new \ZipArchive; $zip->open($file);
                $images = []; for ($i = 0; $i < $zip->numFiles; $i++) { if (str_starts_with($zip->getNameIndex($i), 'word/media/')) { $images[] = $zip->getNameIndex($i); } }
                $this->assertCount($roots ? 1 : 0, $images); $zip->close();
            } finally { unlink($file); }
        }
    }

    public function test_oversized_html_is_rejected_before_parsing(): void
    {
        $this->expectException(\RuntimeException::class);
        (new DocumentResourcePolicy)->prepare(str_repeat('X', 8 * 1024 * 1024 + 1));
    }
}
