<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Services\ReferenceDataResolver;

class DownloadPathSecurityTest extends TestCase
{
    private string $root;
    private string $originalStoragePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([
            \Yarm\Yarm\Middleware\LoadUserRelations::class,
            \Yarm\Yarm\Middleware\SetUserLanguage::class,
        ]);
        config(['database.default' => 'download_security', 'database.connections.download_security' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        Schema::create('files', function (Blueprint $t) {
            $t->id(); $t->integer('ref_id'); $t->string('name'); $t->integer('license_id'); $t->string('comment')->default('');
        });
        Schema::create('refs', function (Blueprint $t) { $t->id(); $t->integer('user_id'); $t->integer('status_id'); });
        DB::table('refs')->insert(['id' => 1, 'user_id' => 1, 'status_id' => 1]);
        $resolver = \Mockery::mock(ReferenceDataResolver::class);
        $resolver->shouldReceive('licenseId')->with('All rights reserved')->andReturn(1);
        $resolver->shouldReceive('statusId')->with('Checked')->andReturn(1);
        $this->app->instance(ReferenceDataResolver::class, $resolver);
        $this->root = sys_get_temp_dir().'/yarm_download_security_'.bin2hex(random_bytes(8));
        mkdir($this->root, 0700);
        $this->originalStoragePath = $this->app->storagePath();
        $this->login();
        Gate::define('download-file', fn () => true);
        Gate::define('edit-only-own-ref', fn () => true);
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->originalStoragePath);
        Storage::forgetDisk(['download_security', 'local']);
        (new Filesystem)->deleteDirectory($this->root);
        parent::tearDown();
    }

    public static function disks(): array
    {
        return [['shared'], ['dedicated'], ['legacy']];
    }

    private function configureDisk(string $mode): void
    {
        $disk = 'download_security';
        $storageDisk = $disk;
        $diskRoot = $this->root;
        if ($mode === 'dedicated') {
            $storageDisk = 'local';
        } elseif ($mode === 'legacy') {
            $this->app->useStoragePath($this->root);
            $disk = $storageDisk = 'local';
            $diskRoot = $this->root.'/app/private';
            mkdir($diskRoot, 0700, true);
            mkdir($this->root.'/app/uploads', 0700);
        }
        config(['filesystems.disks.'.$disk => ['driver' => 'local', 'root' => $diskRoot],
            'yarm.storage_disk' => $storageDisk, 'yarm.uploads_disk' => $disk,
            'yarm.uploads_root' => 'uploads']);
        Storage::forgetDisk($disk);
        $disk = FileController::uploadsStorage();
        $disk->put('sentinel.txt', 'SIBLING_SECRET');
        $disk->put(FileController::getUploadsPath('nested/Über den Text 100%.txt'), 'UPLOAD_CONTENT');
        DB::table('files')->insert(['ref_id' => 1, 'name' => 'nested/Über den Text 100%.txt', 'license_id' => 2]);
    }

    #[DataProvider('disks')]
    public function test_nested_upload_downloads_preserve_content(string $mode): void
    {
        $this->configureDisk($mode);
        $response = $this->get($this->url('nested/Über den Text 100%.txt'));
        $response->assertOk();
        $this->assertSame('UPLOAD_CONTENT', $response->streamedContent());
    }

    public static function unsafePaths(): array
    {
        $cases = [];
        foreach (['shared', 'dedicated', 'legacy'] as $mode) {
            foreach (['../sentinel.txt', 'nested/../../sentinel.txt', 'nested/../sentinel.txt',
                '..\\sentinel.txt', 'nested\\..\\sentinel.txt', '/sentinel.txt',
                '//server/sentinel.txt', 'C:/sentinel.txt', 'file:///sentinel.txt',
                './sentinel.txt', 'nested//sentinel.txt', "sentinel\0.txt", "sentinel\n.txt",
                "sentinel\u{200b}.txt"] as $path) {
                $cases[$mode.' '.json_encode($path)] = [$mode, $path];
            }
        }
        return $cases;
    }

    #[DataProvider('unsafePaths')]
    public function test_malformed_paths_are_rejected_without_serving_sibling(string $mode, string $path): void
    {
        $this->configureDisk($mode);
        $this->getJson($this->url($path))->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_browser_traversal_redirects_with_validation_error(): void
    {
        $this->configureDisk('shared');
        $this->from('/')->get($this->url('../sentinel.txt'))->assertRedirect('/')
            ->assertSessionHasErrors('name');
    }

    public function test_percent_encoded_traversal_is_rejected_after_http_decoding(): void
    {
        $this->configureDisk('shared');
        $endpoint = '/'.strtolower(config('yarm.sys_name')).'/downloadFile?name=';
        foreach (['%2e%2e%2fsentinel.txt', '%2e%2e%5csentinel.txt'] as $encoded) {
            $this->getJson($endpoint.$encoded)->assertUnprocessable()->assertJsonValidationErrors('name');
        }
    }

    public function test_missing_or_array_name_is_rejected(): void
    {
        $this->getJson($this->url(null))->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->getJson($this->url(['../sentinel.txt']))->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_missing_valid_file_keeps_existing_error_response(): void
    {
        $this->configureDisk('shared');
        DB::table('files')->insert(['ref_id' => 1, 'name' => 'missing.txt', 'license_id' => 2]);
        $this->from('/')->get($this->url('missing.txt'))->assertRedirect('/')->assertSessionHasErrors();
    }

    public function test_download_permission_is_still_required(): void
    {
        Gate::define('download-file', fn () => false);
        $this->getJson($this->url('../sentinel.txt'))->assertForbidden();
    }

    public function test_website_downloads_keep_file_eligibility_checks(): void
    {
        $this->configureDisk('shared');
        $this->login(true);
        DB::table('files')->delete();
        $name = 'nested/Über den Text 100%.txt';
        $this->getJson($this->url($name))->assertForbidden();
        DB::table('files')->insert(['ref_id' => 1, 'name' => $name, 'license_id' => 1, 'comment' => '']);
        $this->getJson($this->url($name))->assertForbidden();
        DB::table('files')->update(['license_id' => 2, 'comment' => 'cover']);
        $this->getJson($this->url($name))->assertForbidden();
        DB::table('files')->update(['comment' => '']);
        $response = $this->get($this->url($name))->assertOk();
        $this->assertSame('UPLOAD_CONTENT', $response->streamedContent());
    }

    private function login(bool $website = false): void
    {
        $user = new User;
        $user->forceFill(['id' => 1, 'enabled' => 'true']);
        $role = (new Roles4user)->forceFill(['role' => $website ? 'Website' : 'Reader']);
        $user->setRelation('roles', collect([$role]));
        $user->setRelation('options', null);
        $this->actingAs($user);
    }

    private function url(mixed $name): string
    {
        return '/'.strtolower(config('yarm.sys_name')).'/downloadFile'
            .($name === null ? '' : '?'.http_build_query(['name' => $name]));
    }
}
