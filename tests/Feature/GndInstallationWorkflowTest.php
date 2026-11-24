<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;
use Yarm\Yarm\Services\{GndInstallationWorkflow,GndLedgerProvisioner,ViafSchedulerProvisioner,AuthorityInstallationEnvironment};

class GndInstallationWorkflowTest extends TestCase
{
    private string $dir;
    private string $environment;
    private string $storage;
    private string $bootstrap;
    private ?string $user;
    protected function setUp(): void
    {
        parent::setUp();
        $this->dir=sys_get_temp_dir().'/gnd-install-'.bin2hex(random_bytes(8));mkdir($this->dir);
        $this->environment=$this->app->environmentPath();$this->storage=$this->app->storagePath();$this->bootstrap=$this->app->bootstrapPath();
        $this->app->useEnvironmentPath($this->dir);$this->app->useStoragePath($this->dir.'/storage');$this->app->useBootstrapPath($this->dir.'/bootstrap');
        file_put_contents($this->dir.'/.env',"APP_NAME=Example\nPRIVATE_SETTING=synthetic_test_value\nYARM_VIAF_ENABLED=true\n");chmod($this->dir.'/.env',0640);
        $this->user=function_exists('posix_geteuid')?posix_getpwuid(posix_geteuid())['name']:null;
        config(['cache.default'=>'file','yarm-gnd.enabled'=>false,'yarm-gnd.ledger'=>$this->dir.'/shared/requests.json',
            'yarm-gnd.backlog'=>$this->dir.'/storage/app/yarm/gnd/person-retries.json','yarm-gnd.requests_per_minute'=>60,
            'yarm-viaf.ledger'=>$this->dir.'/viaf/budget.json','yarm-viaf.backlog'=>$this->dir.'/viaf/retries.json']);
    }
    protected function tearDown(): void
    {
        $this->app->useEnvironmentPath($this->environment);$this->app->useStoragePath($this->storage);$this->app->useBootstrapPath($this->bootstrap);
        File::deleteDirectory($this->dir);parent::tearDown();
    }
    public function test_on_prepares_both_directories_and_preserves_existing_quota_backlog_and_env(): void
    {
        $prepare=app(GndLedgerProvisioner::class);$prepare->prepare($this->user);
        $ledger=config('yarm-gnd.ledger');$backlog=config('yarm-gnd.backlog');
        $quota="{\n\"attempts\":[123],\"pause_until\":9999999999}\n";$tasks='{"names":{"one":{"status":"pending"}}}';
        file_put_contents($ledger,$quota);file_put_contents($ledger.'.lock','existing-lock');file_put_contents($backlog,$tasks);
        chmod($ledger,0640);chmod(dirname($ledger),0750);
        $this->mock(ViafSchedulerProvisioner::class)->shouldReceive('prepare')->twice()->with($this->user,'auto','GND')->andReturn(['status'=>'existing']);
        $service=app(GndInstallationWorkflow::class);$result=$service->configure('on',$this->user,'auto',$ledger,30);
        $this->assertTrue($result['enabled']);$this->assertSame(30,config('yarm-gnd.requests_per_minute'));
        $env=file_get_contents($this->dir.'/.env');
        $this->assertStringContainsString('YARM_GND_FIRST_ENABLED=true',$env);
        $this->assertStringContainsString('YARM_VIAF_ENABLED=true',$env);
        $this->assertStringContainsString('PRIVATE_SETTING=synthetic_test_value',$env);
        $this->assertSame($quota,file_get_contents($ledger));$this->assertSame($tasks,file_get_contents($backlog));
        $this->assertSame('existing-lock',file_get_contents($ledger.'.lock'));
        $this->assertSame(0640,fileperms($ledger)&0777);$this->assertSame(0750,fileperms(dirname($ledger))&07777);
        $this->assertSame(0600,fileperms($result['backup'])&0777);$this->assertSame(0640,fileperms($this->dir.'/.env')&0777);
        $this->assertNull($service->configure('on',$this->user,'auto',$ledger,30)['backup']);
    }
    public function test_opt_out_and_default_keep_create_no_directory_or_scheduler(): void
    {
        $this->mock(GndLedgerProvisioner::class)->shouldNotReceive('prepare');
        $this->mock(ViafSchedulerProvisioner::class)->shouldNotReceive('prepare');
        $service=app(GndInstallationWorkflow::class);$old=file_get_contents($this->dir.'/.env');
        $this->assertNull($service->configure('keep')['backup']);$this->assertSame($old,file_get_contents($this->dir.'/.env'));
        $this->assertFalse($service->configure('off')['enabled']);
        $this->assertStringContainsString('YARM_GND_FIRST_ENABLED=false',file_get_contents($this->dir.'/.env'));
        $this->assertDirectoryDoesNotExist($this->dir.'/shared');
    }
    public function test_scheduler_failure_never_persists_opt_in_and_restores_runtime_settings(): void
    {
        $this->mock(ViafSchedulerProvisioner::class)->shouldReceive('prepare')->once()->andThrow(new \RuntimeException('No scheduler'));
        $old=file_get_contents($this->dir.'/.env');
        try {app(GndInstallationWorkflow::class)->configure('on',$this->user);$this->fail('Accepted missing scheduler');}
        catch(\RuntimeException $e){$this->assertSame('No scheduler',$e->getMessage());}
        $this->assertSame($old,file_get_contents($this->dir.'/.env'));$this->assertFalse(config('yarm-gnd.enabled'));
        $this->assertFileDoesNotExist(config('yarm-gnd.ledger'));
    }
    public function test_check_only_never_creates_missing_directories_and_cli_checks_prepared_access(): void
    {
        try {app(GndLedgerProvisioner::class)->prepare($this->user,false);$this->fail('Missing directory passed');}
        catch(\RuntimeException $e){$this->assertStringContainsString('missing',$e->getMessage());}
        $this->assertDirectoryDoesNotExist($this->dir.'/shared');
        $this->artisan('yarm:prepare-gnd',['--app-user'=>$this->user])->assertExitCode(0);
        $this->artisan('yarm:prepare-gnd',['--app-user'=>$this->user,'--check'=>true])->assertExitCode(0);
        $this->assertFileDoesNotExist(config('yarm-gnd.ledger'));$this->assertFileDoesNotExist(config('yarm-gnd.backlog'));
    }
    public function test_corrupt_ledger_is_preserved_and_root_must_supply_actual_user(): void
    {
        $prepare=app(GndLedgerProvisioner::class);$prepare->prepare($this->user);
        $path=config('yarm-gnd.ledger');file_put_contents($path,'{broken');
        try {$prepare->prepare($this->user);$this->fail('Corrupt ledger accepted');}
        catch(\RuntimeException $e){$this->assertStringContainsString('access check failed',$e->getMessage());}
        $this->assertSame('{broken',file_get_contents($path));
        if(function_exists('posix_geteuid') && posix_geteuid()===0){
            $old=getenv('APP_USER');putenv('APP_USER');
            try {$prepare->prepare();$this->fail('Root-only access accepted');}
            catch(\RuntimeException $e){$this->assertStringContainsString('--app-user',$e->getMessage());}
            finally{putenv($old===false?'APP_USER':'APP_USER='.$old);}
        }
    }
    public function test_cli_external_scheduler_and_bad_rate_validation(): void
    {
        $this->artisan('yarm:configure-gnd',['mode'=>'on','--app-user'=>$this->user,'--scheduler'=>'external','--requests-per-minute'=>40])->assertExitCode(0);
        $this->assertTrue(config('yarm-gnd.enabled'));
        $this->assertStringContainsString('YARM_GND_REQUESTS_PER_MINUTE="40"',file_get_contents($this->dir.'/.env'));
        $before=file_get_contents($this->dir.'/.env');
        $this->artisan('yarm:configure-gnd',['mode'=>'on','--requests-per-minute'=>'invalid'])->assertExitCode(1);
        $this->assertSame($before,file_get_contents($this->dir.'/.env'));
    }
    public function test_duplicate_settings_relative_paths_and_viaf_aliases_are_rejected(): void
    {
        $prepare=app(GndLedgerProvisioner::class);
        foreach(['relative.json',config('yarm-viaf.ledger'),config('yarm-gnd.backlog')] as $path){
            try {$prepare->validatePath($path);$this->fail('Invalid path accepted');}
            catch(\RuntimeException $e){$this->assertNotEmpty($e->getMessage());}
        }
        file_put_contents($this->dir.'/.env',"YARM_GND_FIRST_ENABLED=false\n export YARM_GND_FIRST_ENABLED = true\n");
        $old=file_get_contents($this->dir.'/.env');
        try {app(AuthorityInstallationEnvironment::class)->write('gnd',['YARM_GND_FIRST_ENABLED'=>false]);$this->fail('Duplicate accepted');}
        catch(\RuntimeException $e){$this->assertStringContainsString('Duplicate',$e->getMessage());}
        $this->assertSame($old,file_get_contents($this->dir.'/.env'));
    }
    public function test_persistent_cache_is_required_before_opt_in(): void
    {
        config(['cache.default'=>'array']);$before=file_get_contents($this->dir.'/.env');
        try {app(GndInstallationWorkflow::class)->configure('on',$this->user);$this->fail('Transient cache accepted');}
        catch(\RuntimeException $e){$this->assertStringContainsString('persistent cache',$e->getMessage());}
        $this->assertSame($before,file_get_contents($this->dir.'/.env'));$this->assertFalse(config('yarm-gnd.enabled'));
    }
    public function test_installer_routes_explicit_gnd_choice_before_publishing(): void
    {
        $this->mock(\Yarm\Yarm\Services\ViafInstallationWorkflow::class)->shouldReceive('configure')->once()
            ->with('off',$this->user,'external')->andReturn(['enabled'=>false,'backup'=>null]);
        $this->mock(GndInstallationWorkflow::class)->shouldReceive('configure')->once()
            ->with('on',$this->user,'external')->andThrow(new \RuntimeException('Captured GND installer choice'));
        $this->artisan('yarm:install',['--viaf'=>'off','--gnd'=>'on','--app-user'=>$this->user,'--scheduler'=>'external'])
            ->expectsOutput('Captured GND installer choice')->assertExitCode(1);
    }
    public function test_windows_requires_explicit_external_scheduler_without_persisting_a_failed_opt_in(): void
    {
        $windows=new class extends ViafSchedulerProvisioner {public function onWindows(): bool{return true;}};
        $this->app->instance(ViafSchedulerProvisioner::class,$windows);
        $before=file_get_contents($this->dir.'/.env');
        try {app(GndInstallationWorkflow::class)->configure('on',$this->user);$this->fail('Implicit Windows scheduler accepted');}
        catch(\RuntimeException $e){$this->assertStringContainsString('GND setup is not complete',$e->getMessage());}
        $this->assertSame($before,file_get_contents($this->dir.'/.env'));
        $result=app(GndInstallationWorkflow::class)->configure('on',$this->user,'external');
        $this->assertSame('external',$result['scheduler']['status']);
        $this->assertStringContainsString('yarm-windows-tasks.ps1',$result['scheduler']['windows_task']);
    }
    public function test_actual_application_user_can_use_both_directories_without_changing_quota(): void
    {
        if(!function_exists('posix_geteuid')||posix_geteuid()!==0||!posix_getpwnam('www-data'))$this->markTestSkipped('Requires root and www-data');
        $result=app(GndLedgerProvisioner::class)->prepare('www-data');
        foreach([$result,$result['backlog']] as $state){
            $this->assertSame('www-data',$state['app_user']);
            $this->assertSame(02770,fileperms($state['directory'])&07777);
            $this->assertSame(posix_getpwnam('www-data')['gid'],filegroup($state['directory']));
            $this->assertFalse($state['ledger_exists']);
        }
    }
}
