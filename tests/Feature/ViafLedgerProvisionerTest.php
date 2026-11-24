<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;
use Yarm\Yarm\Services\ViafLedgerProvisioner;

class ViafLedgerProvisionerTest extends TestCase
{
    private string $dir;
    private string $user;
    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/yarm-viaf-provision-'.bin2hex(random_bytes(8));
        $this->user = function_exists('posix_geteuid') ? posix_getpwuid(posix_geteuid())['name'] : '';
        config(['yarm-viaf.enabled'=>true,'yarm-viaf.ledger'=>$this->dir.'/custom/nested/quota.json']);
    }
    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }
    public function test_missing_custom_directory_is_created_but_no_quota_state_is_initialized(): void
    {
        $service = app(ViafLedgerProvisioner::class);
        $result = $service->prepare($this->user ?: null);
        $this->assertTrue(is_dir($this->dir.'/custom/nested'));
        $this->assertFalse($result['ledger_exists']);
        $this->assertFileDoesNotExist(config('yarm-viaf.ledger'));
        $this->assertSame([],glob($this->dir.'/custom/nested/.yarm-viaf-probe-*'));
        $this->assertSame([],$service->prepare($this->user ?: null)['created_directories']);
    }
    public function test_existing_ledger_and_lock_bytes_and_permissions_are_preserved(): void
    {
        $service = app(ViafLedgerProvisioner::class);
        $service->prepare($this->user ?: null);
        $path = config('yarm-viaf.ledger');
        $json = "{\n  \"attempts\": [123], \"pause_until\": 9999999999\n}\n";
        file_put_contents($path,$json); file_put_contents($path.'.lock','existing lock');
        chmod(dirname($path),0750); chmod($path,0640);
        $mode = fileperms($path); $dirMode = fileperms(dirname($path));
        $this->assertTrue($service->prepare($this->user ?: null)['ledger_exists']);
        $this->assertSame($json,file_get_contents($path));
        $this->assertSame('existing lock',file_get_contents($path.'.lock'));
        clearstatcache();
        $this->assertSame($mode,fileperms($path));
        $this->assertSame($dirMode,fileperms(dirname($path)));
    }
    public function test_check_only_missing_directory_fails_without_creating_it(): void
    {
        try { app(ViafLedgerProvisioner::class)->prepare($this->user ?: null,false); $this->fail('Expected missing directory.'); }
        catch (\RuntimeException $error) { $this->assertStringContainsString('missing',$error->getMessage()); }
        $this->assertDirectoryDoesNotExist($this->dir);
    }
    public function test_real_application_user_access_is_checked_instead_of_roots_access(): void
    {
        if (!function_exists('posix_geteuid') || posix_geteuid() !== 0 || !posix_getpwnam('www-data')) $this->markTestSkipped('Needs root and www-data.');
        mkdir($this->dir,0700);
        config(['yarm-viaf.ledger'=>$this->dir.'/quota.json']);
        try { app(ViafLedgerProvisioner::class)->prepare('www-data'); $this->fail('Root-only directory must not pass.'); }
        catch (\RuntimeException $error) { $this->assertStringContainsString('www-data',$error->getMessage()); }
        chmod($this->dir,02770); chgrp($this->dir,posix_getpwnam('www-data')['gid']);
        $result = app(ViafLedgerProvisioner::class)->prepare('www-data');
        $this->assertSame('www-data',$result['app_user']);
        $this->assertFileDoesNotExist(config('yarm-viaf.ledger'));
    }
    public function test_root_creates_all_missing_custom_parents_for_actual_application_group(): void
    {
        if (!function_exists('posix_geteuid') || posix_geteuid() !== 0 || !posix_getpwnam('www-data')) $this->markTestSkipped('Needs root and www-data.');
        $result = app(ViafLedgerProvisioner::class)->prepare('www-data');
        foreach ($result['created_directories'] as $dir) {
            $this->assertSame(posix_getpwnam('www-data')['gid'],filegroup($dir));
            $this->assertSame(02770,fileperms($dir) & 07777);
        }
        $this->assertFileDoesNotExist(config('yarm-viaf.ledger'));
    }
    public function test_installer_failure_is_actionable_and_happens_before_publishing(): void
    {
        $this->mock(ViafLedgerProvisioner::class, function ($mock) {
            $mock->shouldReceive('prepare')->once()->with('missing-php-user')
                ->andThrow(new \RuntimeException('Cannot resolve application user missing-php-user.'));
        });
        $this->artisan('yarm:install',['--app-user'=>'missing-php-user'])
            ->expectsOutput('Cannot resolve application user missing-php-user.')->assertExitCode(1);
    }
    public function test_stale_configuration_cache_is_not_mistaken_for_disabled_budgeting(): void
    {
        config(['yarm-viaf.enabled'=>null]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('config:clear');
        app(ViafLedgerProvisioner::class)->prepare($this->user ?: null);
    }
    public function test_corrupt_existing_ledger_is_not_reset(): void
    {
        $service = app(ViafLedgerProvisioner::class); $service->prepare($this->user ?: null);
        $path = config('yarm-viaf.ledger'); file_put_contents($path,'{broken');
        try { $service->prepare($this->user ?: null); $this->fail('Corrupt ledger accepted.'); }
        catch (\RuntimeException $error) { $this->assertStringContainsString('access check failed',$error->getMessage()); }
        $this->assertSame('{broken',file_get_contents($path));
    }
    public function test_disabled_guard_does_not_provision_and_relative_paths_are_rejected(): void
    {
        config(['yarm-viaf.enabled'=>false]);
        $this->assertSame(['enabled'=>false],app(ViafLedgerProvisioner::class)->prepare());
        $this->assertDirectoryDoesNotExist($this->dir);
        config(['yarm-viaf.enabled'=>true,'yarm-viaf.ledger'=>'relative/ledger.json']);
        $this->expectException(\RuntimeException::class);
        app(ViafLedgerProvisioner::class)->prepare($this->user ?: null);
    }
}
