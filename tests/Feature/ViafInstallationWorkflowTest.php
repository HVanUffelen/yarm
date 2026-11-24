<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;
use Yarm\Yarm\Services\ViafInstallationWorkflow;
use Yarm\Yarm\Services\ViafSchedulerProvisioner;
use Yarm\Yarm\Services\ViafLedgerProvisioner;

class ViafInstallationWorkflowTest extends TestCase
{
    private string $dir;
    private string $envPath;
    private string $storage;
    protected function setUp(): void
    {
        parent::setUp();
        $this->dir=sys_get_temp_dir().'/viaf-options-'.bin2hex(random_bytes(8)); mkdir($this->dir);
        $this->envPath=$this->app->environmentPath(); $this->storage=$this->app->storagePath();
        $this->app->useEnvironmentPath($this->dir); $this->app->useStoragePath($this->dir.'/storage');
        file_put_contents($this->dir.'/.env',"APP_NAME=Example\nDB_PASSWORD=keep_this_private\n");
        config(['yarm-viaf.enabled'=>true,'yarm-viaf.lookups_enabled'=>true,'yarm-viaf.ledger'=>$this->dir.'/storage/app/yarm/viaf/budget.json']);
    }
    protected function tearDown(): void
    {
        $this->app->useEnvironmentPath($this->envPath); $this->app->useStoragePath($this->storage);
        File::deleteDirectory($this->dir); parent::tearDown();
    }
    public function test_opt_out_is_persisted_without_creating_ledger_or_scheduler(): void
    {
        $this->mock(ViafLedgerProvisioner::class)->shouldNotReceive('prepare');
        $this->mock(ViafSchedulerProvisioner::class)->shouldNotReceive('prepare');
        $result=app(ViafInstallationWorkflow::class)->configure('off');
        $this->assertFalse($result['enabled']);
        $this->assertFalse(config('yarm.viaf'));
        $text=file_get_contents($this->dir.'/.env');
        $this->assertStringContainsString('YARM_VIAF_ENABLED=false',$text);
        $this->assertStringContainsString('DB_PASSWORD=keep_this_private',$text);
        $this->assertFileDoesNotExist(config('yarm-viaf.ledger'));
        $this->assertSame(0600,fileperms($result['backup']) & 0777);
    }
    public function test_fresh_installer_yes_selects_viaf_setup(): void
    {
        $this->checkInstallerChoice(true, 'on');
    }
    public function test_fresh_installer_no_skips_viaf_setup(): void
    {
        $this->checkInstallerChoice(false, 'off');
    }
    private function checkInstallerChoice(bool $answer, string $expected): void
    {
        $original = $this->app->configPath();
        $repository = \Illuminate\Support\Env::getRepository();
        $previous = [];
        foreach (['YARM_VIAF_ENABLED','YARM_VIAF'] as $key) {
            $previous[$key] = $repository->get($key);
            $repository->clear($key);
        }
        $this->app->useConfigPath($this->dir.'/fresh-config');
        $this->mock(ViafInstallationWorkflow::class)->shouldReceive('configure')->once()
            ->with($expected,null,'auto')->andThrow(new \RuntimeException('Choice captured before publishing.'));
        try {
            $this->artisan('yarm:install')
                ->expectsConfirmation('Enable optional VIAF authority lookups and automatic retries?', $answer ? 'yes' : 'no')
                ->expectsOutput('Choice captured before publishing.')->assertExitCode(1);
        } finally {
            $this->app->useConfigPath($original);
            foreach ($previous as $key=>$value) {
                $repository->clear($key);
                if ($value !== null) $repository->set($key,$value);
            }
        }
    }
    public function test_opt_in_prepares_directory_scheduler_and_saves_choice_once(): void
    {
        $this->mock(ViafSchedulerProvisioner::class)->shouldReceive('prepare')->twice()->andReturn(['status'=>'created']);
        $user=function_exists('posix_geteuid') ? posix_getpwuid(posix_geteuid())['name'] : null;
        $service=app(ViafInstallationWorkflow::class);
        $result=$service->configure('on',$user);
        $this->assertTrue($result['enabled']);
        $this->assertTrue(config('yarm.viaf'));
        $this->assertDirectoryExists(dirname(config('yarm-viaf.ledger')));
        $this->assertFileDoesNotExist(config('yarm-viaf.ledger'));
        $this->assertStringContainsString('YARM_VIAF_ENABLED=true',file_get_contents($this->dir.'/.env'));
        $this->assertNull($service->configure('on',$user)['backup']);
    }
    public function test_missing_scheduler_does_not_persist_opt_in(): void
    {
        $old=file_get_contents($this->dir.'/.env');
        $this->mock(ViafLedgerProvisioner::class)->shouldReceive('prepare')->once()->andReturn(['enabled'=>true]);
        $this->mock(ViafSchedulerProvisioner::class)->shouldReceive('prepare')->once()->andThrow(new \RuntimeException('Cron unavailable'));
        try { app(ViafInstallationWorkflow::class)->configure('on'); $this->fail('Expected scheduler failure.'); }
        catch (\RuntimeException $error) { $this->assertSame('Cron unavailable',$error->getMessage()); }
        $this->assertSame($old,file_get_contents($this->dir.'/.env'));
    }
    public function test_shared_path_and_existing_quota_are_preserved_when_configuring_fleet(): void
    {
        $path=$this->dir.'/shared/ledger.json'; mkdir(dirname($path));
        $bytes="{\"attempts\":[123],\"pause_until\":9999999999}"; file_put_contents($path,$bytes);
        $this->mock(ViafSchedulerProvisioner::class)->shouldReceive('prepare')->once()->andReturn(['status'=>'existing']);
        $user=function_exists('posix_geteuid') ? posix_getpwuid(posix_geteuid())['name'] : null;
        app(ViafInstallationWorkflow::class)->configure('keep',$user,'auto',$path);
        $this->assertSame($bytes,file_get_contents($path));
        $this->assertStringContainsString('YARM_VIAF_BUDGET_PATH="'.$path.'"',file_get_contents($this->dir.'/.env'));
    }
}
