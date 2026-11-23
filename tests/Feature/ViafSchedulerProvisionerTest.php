<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;
use Yarm\Yarm\Services\ViafSchedulerProvisioner;

class ViafSchedulerProvisionerTest extends TestCase
{
    private string $dir;
    private string $base;
    private string $storage;
    private array $env=[];
    protected function setUp(): void
    {
        parent::setUp();
        $this->dir=sys_get_temp_dir().'/viaf-cron-'.bin2hex(random_bytes(8)); mkdir($this->dir.'/bin',0777,true);
        mkdir($this->dir.'/application with spaces');
        $this->base=$this->app->basePath(); $this->storage=$this->app->storagePath();
        $this->app->setBasePath($this->dir.'/application with spaces'); $this->app->useStoragePath($this->dir.'/storage');
        foreach (['PATH','USER','APP_USER','CRON_FIXTURE_FILE'] as $key) $this->env[$key]=getenv($key);
        putenv('PATH='.$this->dir.'/bin:'.getenv('PATH')); putenv('USER='.basename($this->dir)); putenv('APP_USER');
        putenv('CRON_FIXTURE_FILE='.$this->dir.'/crontab');
        $stub=<<<'SH'
#!/bin/sh
if [ "$1" = '-l' ]; then
  if [ -f "$CRON_FIXTURE_FILE" ]; then cat "$CRON_FIXTURE_FILE"; else echo 'no crontab for test user' >&2; exit 1; fi
elif [ "$1" = '-' ]; then cat > "$CRON_FIXTURE_FILE"
else exit 2
fi
SH;
        $stub=str_replace('"$CRON_FIXTURE_FILE"',escapeshellarg($this->dir.'/crontab'),$stub);
        file_put_contents($this->dir.'/bin/crontab',str_replace("\r\n","\n",$stub)); chmod($this->dir.'/bin/crontab',0755);
    }
    protected function tearDown(): void
    {
        @unlink(sys_get_temp_dir().'/yarm-crontab-'.hash('sha256',basename($this->dir)).'.lock');
        foreach ($this->env as $key=>$value) putenv($value === false ? $key : $key.'='.$value);
        $this->app->setBasePath($this->base); $this->app->useStoragePath($this->storage);
        File::deleteDirectory($this->dir); parent::tearDown();
    }

    public function test_gnd_reuses_the_same_scheduler_as_viaf_without_a_duplicate_entry(): void
    {
        $scheduler=app(ViafSchedulerProvisioner::class);
        $this->assertSame('created',$scheduler->prepare(null,'auto')['status']);
        $this->assertSame('existing',$scheduler->prepare(null,'auto','GND')['status']);
        $this->assertSame(1,substr_count(file_get_contents($this->dir.'/crontab'),'artisan schedule:run'));
    }
    public function test_opt_in_adds_one_entry_and_preserves_other_cron_jobs(): void
    {
        $old="MAILTO=example@example.org\n# Keep this comment\n0 2 * * * /opt/backup\n";
        file_put_contents($this->dir.'/crontab',$old);
        $service=app(ViafSchedulerProvisioner::class);
        $first=$service->prepare(); $this->assertSame('created',$first['status']);
        $text=file_get_contents($this->dir.'/crontab');
        $this->assertStringStartsWith($old,$text); $this->assertSame(1,substr_count($text,'artisan schedule:run'));
        $this->assertSame('existing',$service->prepare()['status']);
        $this->assertSame($text,file_get_contents($this->dir.'/crontab'));
        $this->assertSame($old,file_get_contents($first['backup']));
    }
    public function test_existing_unmanaged_scheduler_is_reused(): void
    {
        $old='* * * * * cd '.escapeshellarg($this->app->basePath())." && php artisan schedule:run\n";
        file_put_contents($this->dir.'/crontab',$old);
        $this->assertSame('existing',app(ViafSchedulerProvisioner::class)->prepare()['status']);
        $this->assertSame($old,file_get_contents($this->dir.'/crontab'));
    }
    public function test_external_scheduler_requires_no_crontab_and_preserve_mode_does_not_add_one(): void
    {
        $service=app(ViafSchedulerProvisioner::class);
        $this->assertSame('external',$service->prepare(null,'external')['status']);
        $this->assertSame('not_configured',$service->prepare(null,'preserve')['status']);
        $this->assertFileDoesNotExist($this->dir.'/crontab');
    }
    public function test_windows_points_to_the_task_scheduler_script_instead_of_cron(): void
    {
        $service=new class extends ViafSchedulerProvisioner { public function onWindows(): bool { return true; } };
        foreach (['external'=>'external','preserve'=>'not_configured'] as $mode=>$status) {
            $result=$service->prepare(null,$mode);
            $this->assertSame($status,$result['status']);
            $this->assertStringContainsString('yarm-windows-tasks.ps1 -Tasks Scheduler',$result['windows_task']);
            $this->assertArrayNotHasKey('cron_line',$result);
        }
        try { $service->prepare(); $this->fail('Expected Windows to refuse automatic cron setup.'); }
        catch (\RuntimeException $error) { $this->assertStringContainsString('--scheduler=external',$error->getMessage()); }
        $this->assertFileDoesNotExist($this->dir.'/crontab');
    }
    public function test_existing_hourly_scheduler_is_not_silently_duplicated(): void
    {
        $old='0 * * * * cd '.escapeshellarg($this->app->basePath())." && php artisan schedule:run\n";
        file_put_contents($this->dir.'/crontab',$old);
        try { app(ViafSchedulerProvisioner::class)->prepare(); $this->fail('Expected warning about existing schedule.'); }
        catch (\RuntimeException $error) { $this->assertStringContainsString('not every minute',$error->getMessage()); }
        $this->assertSame($old,file_get_contents($this->dir.'/crontab'));
    }
}
