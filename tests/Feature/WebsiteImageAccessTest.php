<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Services\ReferenceDataResolver;

class WebsiteImageAccessTest extends TestCase
{
    private const REF_ID = 998731;
    private const ALLOWED_FILE_ID = 998732;
    private const DENIED_FILE_ID = 998733;
    private const ALLOWED_PATH = 'website-image-test/allowed.jpg';
    private const DENIED_PATH = 'website-image-test/cover.jpg';
    private const CHECKED_STATUS_ID = 9901;
    private const RESTRICTED_LICENSE_ID = 9902;
    private const PUBLIC_LICENSE_ID = 9903;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'https://catalog.example.test',
            'yarm.sys_name' => 'catalog',
        ]);

        $this->deleteFixtures();
        DB::table('statuses')->insert([
            'id' => self::CHECKED_STATUS_ID,
            'name' => 'Checked',
            'enabled' => 'true',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('licenses')->insert([
            [
                'id' => self::RESTRICTED_LICENSE_ID,
                'name' => 'All rights reserved',
                'link' => '',
                'enabled' => 'true',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => self::PUBLIC_LICENSE_ID,
                'name' => 'Website test license',
                'link' => '',
                'enabled' => 'true',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        ReferenceDataResolver::clear();
        DB::table('refs')->insert([
            'id' => self::REF_ID,
            'user_id' => 1,
            'modifier_id' => 1,
            'status_id' => self::CHECKED_STATUS_ID,
            'title' => 'Website image access fixture',
            'notes' => '[published image](https://catalog.example.test/catalog/image?filename=website-image-test/allowed.jpg)',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('files')->insert([
            [
                'id' => self::ALLOWED_FILE_ID,
                'ref_id' => self::REF_ID,
                'name' => self::ALLOWED_PATH,
                'comment' => 'Published illustration',
                'license_id' => self::PUBLIC_LICENSE_ID,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => self::DENIED_FILE_ID,
                'ref_id' => self::REF_ID,
                'name' => self::DENIED_PATH,
                'comment' => 'Cover',
                'license_id' => self::PUBLIC_LICENSE_ID,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        foreach ([self::ALLOWED_PATH, self::DENIED_PATH] as $path) {
            FileController::uploadsStorage()->put(FileController::getUploadsPath($path), $this->jpeg(300, 200));
        }
    }

    protected function tearDown(): void
    {
        $this->deleteFixtures();
        parent::tearDown();
    }

    public function test_website_user_can_open_only_images_published_in_visible_notes(): void
    {
        $controller = new FileController();
        $allowed = $controller->imageLink($this->websiteRequest('/catalog/image', self::ALLOWED_PATH));

        $this->assertSame(200, $allowed->getStatusCode());
        $this->assertSame('image/jpeg', $allowed->headers->get('Content-Type'));

        try {
            $controller->imageLink($this->websiteRequest('/catalog/image', self::DENIED_PATH));
            $this->fail('An unreferenced full image should be forbidden for Website users.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_website_thumbnail_is_not_available_even_with_a_public_license(): void
    {
        foreach ([$this->websiteRequest('/catalog/thumbnail', self::DENIED_PATH), Request::create('/catalog/thumbnail', 'GET', ['filename' => self::DENIED_PATH])] as $request) {
            try {
                (new FileController())->thumbnailLink($request);
                $this->fail('Public cover thumbnails must not be served.');
            } catch (HttpException $exception) {
                $this->assertSame(404, $exception->getStatusCode());
            }
        }
    }

    public function test_website_download_policy_rejects_cover_comments(): void
    {
        $this->assertFalse(File::isDownloadableByWebsite((new File())->forceFill([
            'license_id' => self::PUBLIC_LICENSE_ID,
            'comment' => 'Cover',
            'name' => self::DENIED_PATH,
        ])));
        $this->assertFalse(File::isDownloadableByWebsite((new File())->forceFill([
            'license_id' => self::PUBLIC_LICENSE_ID,
            'comment' => 'Cover not found',
            'name' => self::DENIED_PATH,
        ])));
        $this->assertTrue(File::isDownloadableByWebsite((new File())->forceFill([
            'license_id' => self::PUBLIC_LICENSE_ID,
            'comment' => 'Published transcription',
            'name' => 'website-image-test/transcription.pdf',
        ])));
    }

    private function websiteRequest(string $uri, string $filename): Request
    {
        $request = Request::create($uri, 'GET', ['filename' => $filename]);
        $request->setLaravelSession(new Store('website-image-test', new ArraySessionHandler(120)));
        $request->setUserResolver(static fn () => new class {
            public function isWebsite(): bool
            {
                return true;
            }
        });

        return $request;
    }

    private function jpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        $color = imagecolorallocate($image, 20, 80, 140);
        imagefill($image, 0, 0, $color);
        ob_start();
        imagejpeg($image, null, 95);
        $contents = ob_get_clean();
        imagedestroy($image);

        return $contents;
    }

    private function deleteFixtures(): void
    {
        if (DB::getSchemaBuilder()->hasTable('files')) {
            DB::table('files')->whereIn('id', [self::ALLOWED_FILE_ID, self::DENIED_FILE_ID])->delete();
        }
        if (DB::getSchemaBuilder()->hasTable('refs')) {
            DB::table('refs')->where('id', self::REF_ID)->delete();
        }
        if (DB::getSchemaBuilder()->hasTable('statuses')) {
            DB::table('statuses')->where('id', self::CHECKED_STATUS_ID)->delete();
        }
        if (DB::getSchemaBuilder()->hasTable('licenses')) {
            DB::table('licenses')->whereIn('id', [self::RESTRICTED_LICENSE_ID, self::PUBLIC_LICENSE_ID])->delete();
        }
        ReferenceDataResolver::clear();
        foreach ([self::ALLOWED_PATH, self::DENIED_PATH] as $path) {
            FileController::uploadsStorage()->delete(FileController::getUploadsPath($path));
        }
        FileController::uploadsStorage()->deleteDirectory(FileController::getUploadsPath('website-image-test'));
    }
}
