<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\DownloadController;

class StoredMarkupBoundaryTest extends TestCase
{
    public function test_import_note_validation_rejects_external_images_without_fetching_them(): void
    {
        config(['app.url'=>'https://app.example.test']);
        $service=app(\Yarm\Yarm\Services\ImportRefPreparationService::class);
        $method=new \ReflectionMethod($service,'normalizeImportedNotes');
        foreach (['![cover](http://127.0.0.1/private)', '![cover][img]' . "\n\n[img]: https://external.example.invalid/image"] as $input) {
            try { $method->invoke($service,$input); $this->fail('External image accepted'); }
            catch (\InvalidArgumentException $error) { $this->assertStringContainsString('external sites',$error->getMessage()); }
        }
        $this->assertSame('![cover](/local/image.png)',$method->invoke($service,'![cover](/local/image.png)'));
    }

    public function test_unsafe_external_links_and_labels_are_inert(): void
    {
        $this->actingAs((new \App\Models\User)->forceFill(['id'=>1]));
        $method=new \ReflectionMethod(DownloadController::class,'makeLinksForLinks');
        $html=$method->invoke(null,['Links'=>[
            ['Value'=>['javascript:alert(1)'],'Comment'=>['<img src=x onerror=alert(1)>'],'License'=>['<script>x</script>']],
            ['Value'=>['https://example.test/?a=1&b=2'],'Comment'=>['Normal & label'],'License'=>['Public']],
        ]],1);
        $this->assertStringNotContainsString('href="javascript:', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('href="https://example.test/?a=1&amp;b=2"',$html);
        $this->assertStringContainsString('Normal &amp; label',$html);
    }

    public function test_file_markup_quotes_urls_and_preserves_literal_labels(): void
    {
        $method=new \ReflectionMethod(DownloadController::class,'storedFileMarkup');
        $name='folder/A "quoted" <img src=x>.txt';
        $html=$method->invoke(null,['id'=>1,'name'=>$name,'comment'=>'<script>x</script>'],1);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&quot;quoted&quot;', $html);
        $this->assertStringContainsString('href="', $html);
        $this->assertStringContainsString('name=folder%2FA%20%22quoted%22', $html);
    }
}
