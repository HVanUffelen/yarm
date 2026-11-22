<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Console\OutputStyle;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\SanctumServiceProvider;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;
use Yarm\Yarm\Console\InstallCommand;

class InstallSanctumMigrationTest extends TestCase
{
    public function test_it_publishes_once_and_preserves_existing_migrations_even_with_force(): void
    {
        $path = sys_get_temp_dir().'/yarm-sanctum-install-'.bin2hex(random_bytes(8));
        $originalDatabasePath = $this->app->databasePath();
        $originalPublishes = ServiceProvider::$publishes;
        $originalGroups = ServiceProvider::$publishGroups;

        try {
            $this->app->useDatabasePath($path);
            $source = dirname((new \ReflectionClass(SanctumServiceProvider::class))->getFileName()).'/../database/migrations';
            ServiceProvider::$publishes[SanctumServiceProvider::class][$source] = $path.'/migrations';
            ServiceProvider::$publishGroups['sanctum-migrations'][$source] = $path.'/migrations';

            $command = new InstallCommand;
            $console = new \Illuminate\Console\Application($this->app, $this->app['events'], $this->app->version());
            $console->add($this->app->make(\Illuminate\Foundation\Console\VendorPublishCommand::class));
            $console->add($command);
            $command->setLaravel($this->app);
            $command->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));
            (new \ReflectionProperty(\Illuminate\Console\Command::class, 'input'))->setValue(
                $command, new ArrayInput([], $command->getDefinition())
            );
            $method = new \ReflectionMethod($command, 'publishSanctumMigration');

            $this->assertSame(0, $method->invoke($command));
            $files = glob($path.'/migrations/*_create_personal_access_tokens_table.php');
            $this->assertCount(1, $files);
            $this->assertStringContainsString("Schema::create('personal_access_tokens'", file_get_contents($files[0]));

            file_put_contents($files[0], "<?php // Installation-owned migration\n");
            $this->assertSame(0, $method->invoke($command));
            $this->assertSame($files, glob($path.'/migrations/*_create_personal_access_tokens_table.php'));
            (new \ReflectionProperty(\Illuminate\Console\Command::class, 'input'))->setValue(
                $command, new ArrayInput(['--force' => true], $command->getDefinition())
            );
            $this->assertSame(0, $method->invoke($command));
            $this->assertSame($files, glob($path.'/migrations/*_create_personal_access_tokens_table.php'));
            $this->assertSame("<?php // Installation-owned migration\n", file_get_contents($files[0]));
        } finally {
            $this->app->useDatabasePath($originalDatabasePath);
            ServiceProvider::$publishes = $originalPublishes;
            ServiceProvider::$publishGroups = $originalGroups;
            File::deleteDirectory($path);
        }
    }
}
