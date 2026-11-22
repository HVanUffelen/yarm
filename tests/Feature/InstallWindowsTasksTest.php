<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Console\OutputStyle;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;
use Yarm\Yarm\Console\InstallCommand;
use Yarm\Yarm\Services\ViafSchedulerProvisioner;

class InstallWindowsTasksTest extends TestCase
{
    public function test_the_task_scheduler_script_is_registered_for_publishing(): void
    {
        $this->assertArrayHasKey('windows-tasks', ServiceProvider::$publishGroups);
        $source = array_key_first(ServiceProvider::$publishGroups['windows-tasks']);

        $this->assertFileExists($source);
        $this->assertSame(base_path('yarm-windows-tasks.ps1'), ServiceProvider::$publishGroups['windows-tasks'][$source]);
        $script = file_get_contents($source);
        $this->assertStringContainsString('artisan queue:work --tries=1 --timeout=0', $script);
        $this->assertStringContainsString('artisan schedule:run', $script);
        $this->assertStringContainsString('-LogonType S4U', $script);
        $this->assertStringContainsString('artisan queue:restart', $script, 'Replacing a worker must let its current job finish.');
        $this->assertStringContainsString('belongs to another application', $script, 'Tasks of another application must not be replaced.');
        $this->assertMatchesRegularExpression('/^[\x00-\x7F]*$/', $script, 'Windows PowerShell 5.1 reads files without a BOM as ANSI.');
    }

    public function test_windows_installs_point_to_the_script_instead_of_systemd(): void
    {
        $windows = $this->queueWorkerReminder(true);
        $this->assertStringContainsString('yarm-windows-tasks.ps1', $windows);
        $this->assertStringNotContainsString('systemd template', $windows);

        $linux = $this->queueWorkerReminder(false);
        $this->assertStringContainsString('yarm-queue.service.example', $linux);
        $this->assertStringNotContainsString('yarm-windows-tasks.ps1', $linux);

        foreach ([$windows, $linux] as $reminder) {
            $this->assertStringContainsString('YARM_BACKGROUND_IMPORTS=true', $reminder);
        }
    }

    private function queueWorkerReminder(bool $windows): string
    {
        $this->app->instance(ViafSchedulerProvisioner::class, new class($windows) extends ViafSchedulerProvisioner {
            public function __construct(private bool $windows) {}

            public function onWindows(): bool
            {
                return $this->windows;
            }
        });

        $command = new InstallCommand;
        $command->setLaravel($this->app);
        $output = new BufferedOutput;
        $command->setOutput(new OutputStyle(new ArrayInput([]), $output));
        (new \ReflectionMethod($command, 'printQueueWorkerReminder'))->invoke($command);

        return $output->fetch();
    }
}
