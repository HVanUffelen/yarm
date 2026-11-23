<?php

namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\ExtensionRegistry;

class InstallCommand extends Command
{
    protected $signature = 'yarm:install {--force : Overwrite any existing published files} {--app-user= : PHP/queue user for privileged setup} {--viaf= : on or off; new interactive installs ask} {--gnd= : on or off; otherwise preserve current choice, default off} {--scheduler=auto : auto creates/reuses cron; external uses your host/container scheduler}';

    protected $description = 'Publish Yarm installation files, prepare authority ledger access and register the host-app provider';

    public function handle(ExtensionRegistry $extensions): int
    {
        $provider = 'Yarm\Yarm\YarmServiceProvider';
        $force = (bool) $this->option('force');

        try {
            $mode = $this->option('viaf');
            $fresh = !is_file(config_path('yarm.php'));
            $envPath = $this->laravel->environmentFilePath();
            $hasChoice = env('YARM_VIAF_ENABLED') !== null || env('YARM_VIAF') !== null || (is_file($envPath)
                && preg_match('/^\s*(?:export\s+)?YARM_VIAF(?:_ENABLED)?\s*=/m',file_get_contents($envPath)));
            if ($mode === null && $fresh && !$hasChoice) {
                $mode = $this->input->isInteractive() && $this->confirm('Enable optional VIAF authority lookups and automatic retries?',false) ? 'on' : 'off';
            }
            $scheduler = $this->option('scheduler');
            if ($mode === null && !$fresh && !$this->input->hasParameterOption('--scheduler')) $scheduler = 'preserve';
            $result = app(\Yarm\Yarm\Services\ViafInstallationWorkflow::class)->configure(
                $mode ?? 'keep',$this->option('app-user'),$scheduler);
            if ($result['backup']) $this->call('config:clear');
            $viaf = $result['ledger'] ?? ['enabled'=>false];
            if ($viaf['enabled']) {
                $this->info('Verified VIAF ledger directory for '.$viaf['app_user'].': '.$viaf['directory']);
                $this->line('Scheduler: '.$result['scheduler']['status'].'. Existing quota data and scheduled jobs are preserved.');
                if (isset($result['scheduler']['cron_line'])) $this->line($result['scheduler']['cron_line']);
                if (isset($result['scheduler']['reason'])) $this->warn($result['scheduler']['reason']);
                if (isset($result['scheduler']['command'])) $this->line($result['scheduler']['command']);
                if (isset($result['scheduler']['windows_task'])) {
                    $this->line('Windows has no cron. Create the scheduler task in PowerShell as administrator:');
                    $this->line($result['scheduler']['windows_task']);
                } else {
                    $this->line('Cron must be running, or your external scheduler must execute Laravel schedule:run each minute.');
                }
            }
            if (!$result['enabled']) $this->info('VIAF lookups are disabled. No ledger or scheduler is required; existing data is preserved.');
            $gndMode=$this->option('gnd');
            $gndScheduler=$gndMode===null && !$this->input->hasParameterOption('--scheduler')?'preserve':$this->option('scheduler');
            $gnd=app(\Yarm\Yarm\Services\GndInstallationWorkflow::class)->configure($gndMode??'keep',$this->option('app-user'),$gndScheduler);
            if ($gnd['backup']) $this->call('config:clear');
            if ($gnd['enabled']) {
                $this->info('Verified GND ledger directory for '.$gnd['ledger']['app_user'].': '.$gnd['ledger']['directory']);
                $this->line('GND scheduler: '.$gnd['scheduler']['status'].'. Existing GND/VIAF data is preserved.');
                foreach (['cron_line','reason','command','windows_task'] as $key) if (isset($gnd['scheduler'][$key])) $this->line($gnd['scheduler'][$key]);
            } else $this->info('GND-first enrichment is disabled; existing request history is preserved.');
        } catch (\Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }

        if ($this->publishSanctumMigration() !== self::SUCCESS) {
            return self::FAILURE;
        }

        $tags = ['yarm', 'public', 'storage', 'database', 'resources', 'app', 'providers', 'queue-worker'];
        if ($this->onWindows()) {
            $tags[] = 'windows-tasks';
        }

        foreach ($tags as $tag) {
            if ($this->publish($provider, $tag, $force) !== self::SUCCESS) {
                return self::FAILURE;
            }
        }

        foreach ($extensions->installerPublishers() as $publisher) {
            if ($this->publish($publisher['provider'], $publisher['tag'], $force) !== self::SUCCESS) {
                return self::FAILURE;
            }
        }

        $providersPath = base_path('bootstrap/providers.php');

        if (!is_file($providersPath)) {
            $this->error('bootstrap/providers.php not found.');
            return self::FAILURE;
        }

        $contents = file_get_contents($providersPath);

        if ($contents === false) {
            $this->error('Could not read bootstrap/providers.php.');
            return self::FAILURE;
        }

        $providerClasses = ['App\Providers\YarmHostAppServiceProvider::class'];

        $missingProviderClasses = array_values(array_filter(
            $providerClasses,
            fn (string $providerClass) => !str_contains($contents, $providerClass)
        ));

        if ($missingProviderClasses === []) {
            $this->info('Published YARM installation files.');
            $this->info('Required providers are already registered.');
            $this->checkBootstrapApp();
            $this->checkAppController();
            $this->checkUserModel();
            $this->printQueueWorkerReminder();
            return self::SUCCESS;
        }

        $providerLines = implode("\n", array_map(
            fn (string $providerClass) => '    ' . $providerClass . ',',
            $missingProviderClasses
        ));

        $updated = preg_replace(
            '/return\s*\[\s*/',
            "return [\n" . $providerLines . "\n",
            $contents,
            1
        );

        if ($updated === null || $updated === $contents) {
            $this->error('Could not update bootstrap/providers.php automatically.');
            $this->line('Add these lines manually:');
            foreach ($missingProviderClasses as $providerClass) {
                $this->line($providerClass . ',');
            }
            return self::FAILURE;
        }

        if (file_put_contents($providersPath, $updated) === false) {
            $this->error('Could not write bootstrap/providers.php.');
            return self::FAILURE;
        }

        $this->info('Published YARM installation files and registered required providers.');
        foreach ($missingProviderClasses as $providerClass) {
            $this->info('Registered ' . str_replace('::class', '', $providerClass) . ' in bootstrap/providers.php.');
        }
        $this->checkBootstrapApp();
        $this->checkAppController();
        $this->checkUserModel();
        $this->printQueueWorkerReminder();

        return self::SUCCESS;
    }

    private function publishSanctumMigration(): int
    {
        // Laravel gives published migrations a new timestamp. Publishing again
        // would create a second migration, even without --force.
        if (glob(database_path('migrations/*_create_personal_access_tokens_table.php')) !== []) {
            $this->info('Preserved the existing Sanctum token-table migration.');
            return self::SUCCESS;
        }

        $result = $this->publish(\Laravel\Sanctum\SanctumServiceProvider::class, 'sanctum-migrations', false);

        if ($result === self::SUCCESS) {
            $this->line('Sanctum migration published. Run php artisan migrate to create the API token table.');
        }

        return $result;
    }

    private function publish(string $provider, string $tag, bool $force): int
    {
        return $this->call('vendor:publish', array_filter([
            '--provider' => $provider,
            '--tag' => $tag,
            '--force' => $force ?: null,
        ], fn ($value) => $value !== null));
    }

    private function printQueueWorkerReminder(): void
    {
        $this->newLine();
        $this->line('Background imports require QUEUE_CONNECTION=database, YARM_BACKGROUND_IMPORTS=true, and a running queue worker.');
        if ($this->onWindows()) {
            $this->line('Windows has no systemd. yarm-windows-tasks.ps1 was published: it creates Task Scheduler tasks for the queue worker and the scheduler.');
            $this->line('Run it in PowerShell as administrator: powershell -ExecutionPolicy Bypass -File .\\yarm-windows-tasks.ps1');
        } else {
            $this->line('A systemd template was published to yarm-queue.service.example.');
        }
        $this->line('After deployment, run migrations and restart workers with php artisan queue:restart.');
    }

    private function onWindows(): bool
    {
        return app(\Yarm\Yarm\Services\ViafSchedulerProvisioner::class)->onWindows();
    }

    private function checkAppController(): void
    {
        $controllerPath = app_path('Http/Controllers/Controller.php');

        if (!is_file($controllerPath)) {
            $this->warn('app/Http/Controllers/Controller.php not found. Restore the Laravel base controller manually.');
            return;
        }

        $contents = file_get_contents($controllerPath);

        if ($contents === false) {
            $this->warn('Could not read app/Http/Controllers/Controller.php. Check the base controller manually.');
            return;
        }

        if (str_contains($contents, 'extends BaseController') &&
            str_contains($contents, 'use Illuminate\\Routing\\Controller as BaseController;')) {
            $this->info('Verified App\\Http\\Controllers\\Controller extends the Laravel base controller.');
            return;
        }

        $updated = $this->patchAppController($contents);

        if ($updated === null) {
            $this->warn('Your app base controller does not extend Illuminate\\Routing\\Controller.');
            $this->line('Update app/Http/Controllers/Controller.php to extend Illuminate\\Routing\\Controller as BaseController.');
            return;
        }

        if (file_put_contents($controllerPath, $updated) === false) {
            $this->warn('Could not write app/Http/Controllers/Controller.php. Patch the base controller manually.');
            return;
        }

        $this->info('Updated App\\Http\\Controllers\\Controller to extend the Laravel base controller.');
    }


    private function checkBootstrapApp(): void
    {
        $bootstrapAppPath = base_path('bootstrap/app.php');

        if (!is_file($bootstrapAppPath)) {
            $this->warn('bootstrap/app.php not found. Remove any local routes/api.php registration manually.');
            return;
        }

        $contents = file_get_contents($bootstrapAppPath);

        if ($contents === false) {
            $this->warn('Could not read bootstrap/app.php. Check local api route registration manually.');
            return;
        }

        if (!str_contains($contents, "routes/api.php")) {
            $this->info('Verified bootstrap/app.php does not register a local routes/api.php file.');
            return;
        }

        $updated = $this->patchBootstrapApp($contents);

        if ($updated === null) {
            $this->warn('bootstrap/app.php still registers a local routes/api.php file.');
            $this->line('Remove the api: __DIR__.\'/../routes/api.php\' entry manually so Yarm package routes can load from the package.');
            return;
        }

        if (file_put_contents($bootstrapAppPath, $updated) === false) {
            $this->warn('Could not write bootstrap/app.php. Remove the local api route registration manually.');
            return;
        }

        $this->info('Updated bootstrap/app.php to stop registering a local routes/api.php file.');
    }

    private function checkUserModel(): void
    {
        $userModelPath = app_path('Models/User.php');

        if (!is_file($userModelPath)) {
            $this->warn('app/Models/User.php not found. Add Yarm\\Yarm\\Traits\\Users4Yarm to your user model manually.');
            return;
        }

        $contents = file_get_contents($userModelPath);

        if ($contents === false) {
            $this->warn('Could not read app/Models/User.php. Check that Users4Yarm is added manually.');
            return;
        }

        $changed = false;

        $normalized = $this->normalizeBrokenUsers4YarmImports($contents);

        if ($normalized !== $contents) {
            $contents = $normalized;
            $changed = true;
        }

        if (!str_contains($contents, 'Laravel\\Sanctum\\HasApiTokens')) {
            $updated = $this->addHasApiTokensImport($contents);

            if ($updated !== null) {
                $contents = $updated;
                $changed = true;
            }
        }

        if (!str_contains($contents, 'Yarm\\Yarm\\Traits\\Users4Yarm')) {
            $updated = $this->addUsers4YarmImport($contents);

            if ($updated === null) {
                $this->warn('Your User model does not import Yarm\\Yarm\\Traits\\Users4Yarm.');
                $this->line('Add this to app/Models/User.php:');
                $this->line('use Yarm\\Yarm\\Traits\\Users4Yarm;');
                $this->line('Then include Users4Yarm in the model trait list.');
                return;
            }

            $contents = $updated;
            $changed = true;
        }

        if (!preg_match('/class\s+\w+[^{]*\{[\s\S]*?^\s*use\s+[^;]*\bUsers4Yarm\b[^;]*;/m', $contents)) {
            $updated = $this->addUsers4YarmTrait($contents);

            if ($updated === null) {
                $this->warn('Your User model imports Users4Yarm but does not appear to use the trait.');
                $this->line('Add Users4Yarm to the model trait list in app/Models/User.php.');
                return;
            }

            $contents = $updated;
            $changed = true;
        }

        if (!preg_match('/class\s+\w+[^{]*\{[\s\S]*?^\s*use\s+[^;]*\bHasApiTokens\b[^;]*;/m', $contents)) {
            $updated = $this->addClassTrait($contents, 'HasApiTokens');

            if ($updated !== null && $updated !== $contents) {
                $contents = $updated;
                $changed = true;
            }
        }

        $verifiedModel = $this->addEmailVerificationContract($contents);
        if ($verifiedModel === null) {
            $this->warn('Could not identify the User declaration. Add Illuminate\\Contracts\\Auth\\MustVerifyEmail to its implemented interfaces manually.');
        } elseif ($verifiedModel !== $contents) {
            $contents = $verifiedModel;
            $changed = true;
        }

        $normalized = $this->normalizeUserModelLayout($contents);

        if ($normalized !== $contents) {
            $contents = $normalized;
            $changed = true;
        }

        if ($changed) {
            if (file_put_contents($userModelPath, $contents) === false) {
                $this->warn('Could not write app/Models/User.php. Add Users4Yarm manually.');
                return;
            }

            $this->info('Updated App\\Models\\User to use Users4Yarm.');
            return;
        }

        $this->info('Verified App\\Models\\User uses Users4Yarm.');
    }

    private function addEmailVerificationContract(string $contents): ?string
    {
        $contract = 'Illuminate\\Contracts\\Auth\\MustVerifyEmail';
        $tokens = token_get_all($contents);
        $code = '';
        foreach ($tokens as $token) {
            $code .= is_array($token)
                ? (in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true) ? ' ' : $token[1])
                : $token;
        }
        $aliases = ['\\'.$contract];
        if (preg_match('/use\s+'.preg_quote($contract, '/').'\s*;/i', $code)) {
            $aliases[] = 'MustVerifyEmail';
        }
        if (preg_match('/use\s+'.preg_quote($contract, '/').'\s+as\s+(\w+)\s*;/i', $code, $import)) {
            $aliases[] = $import[1];
        }
        if (preg_match('/use\s+Illuminate\\\\Contracts\\\\Auth\\\\\{([^}]+)\}\s*;/i', $code, $group)
            && preg_match('/\bMustVerifyEmail\b(?:\s+as\s+(\w+))?/', $group[1], $import)) {
            $aliases[] = $import[1] ?? 'MustVerifyEmail';
        }

        $offset = 0;
        foreach ($tokens as $index => $token) {
            $text = is_array($token) ? $token[1] : $token;
            if (is_array($token) && $token[0] === T_CLASS) {
                $header = '';
                $hasImplements = false;
                $className = null;
                $braceOffset = $offset;
                $declarationEnd = $offset;
                for ($i = $index; $i < count($tokens); $i++) {
                    $part = $tokens[$i];
                    $partText = is_array($part) ? $part[1] : $part;
                    if ($partText === '{') break;
                    if (is_array($part) && $part[0] === T_STRING && $className === null) $className = $partText;
                    if (is_array($part) && $part[0] === T_IMPLEMENTS) $hasImplements = true;
                    $header .= is_array($part) && in_array($part[0], [T_COMMENT, T_DOC_COMMENT], true) ? ' ' : $partText;
                    $braceOffset += strlen($partText);
                    if (!is_array($part) || !in_array($part[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                        $declarationEnd = $braceOffset;
                    }
                }
                if ($className === 'User') {
                    if ($hasImplements) {
                        $interfaces = preg_split('/\bimplements\b/i', $header, 2)[1];
                        foreach (explode(',', $interfaces) as $interface) {
                            if (in_array(trim($interface), $aliases, true)) return $contents;
                        }
                    }
                    return substr_replace($contents, ($hasImplements ? ', ' : ' implements ').'\\'.$contract, $declarationEnd, 0);
                }
            }
            $offset += strlen($text);
        }
        return null;
    }

    private function addUsers4YarmImport(string $contents): ?string
    {
        $updated = preg_replace(
            '/use\s+Illuminate\\\\Notifications\\\\Notifiable;/',
            "use Illuminate\\Notifications\\Notifiable;\nuse Yarm\\Yarm\\Traits\\Users4Yarm;",
            $contents,
            1
        );

        if ($updated === null || $updated === $contents) {
            return null;
        }

        return $updated;
    }

    private function addUsers4YarmTrait(string $contents): ?string
    {
        return $this->addClassTrait($contents, 'Users4Yarm');
    }

    private function normalizeBrokenUsers4YarmImports(string $contents): string
    {
        $updated = preg_replace('/,\s*Users4Yarm(?=\s*;)/', '', $contents);

        return $updated ?? $contents;
    }

    private function addHasApiTokensImport(string $contents): ?string
    {
        $updated = preg_replace(
            '/use\s+Illuminate\\\\Database\\\\Eloquent\\\\Factories\\\\HasFactory;/',
            "use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;\nuse Laravel\\Sanctum\\HasApiTokens;",
            $contents,
            1
        );

        if ($updated === null || $updated === $contents) {
            return null;
        }

        return $updated;
    }

    private function addClassTrait(string $contents, string $traitName): ?string
    {
        if (!preg_match('/class\s+\w+[^{]*\{[\s\S]*?^(\s*use\s+)([^;]+)(;)/m', $contents, $matches, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $fullMatch = $matches[1][0].$matches[2][0].$matches[3][0];
        $fullOffset = $matches[1][1];
        $prefix = $matches[1][0];
        $traitList = $matches[2][0];
        $suffix = $matches[3][0];

        $traits = array_map('trim', explode(',', $traitList));
        $traits = array_values(array_filter($traits, fn ($trait) => $trait !== ''));

        if (in_array($traitName, $traits, true)) {
            return $contents;
        }

        $traits[] = $traitName;

        return substr_replace($contents, $prefix.implode(', ', $traits).$suffix, $fullOffset, strlen($fullMatch));
    }

    private function normalizeUserModelLayout(string $contents): string
    {
        $updated = preg_replace(
            '/use\s+Illuminate\\\\Database\\\\Eloquent\\\\Factories\\\\HasFactory;\s*' .
            'use\s+Laravel\\\\Sanctum\\\\HasApiTokens;\s*' .
            'use\s+Illuminate\\\\Foundation\\\\Auth\\\\User as Authenticatable;\s*' .
            'use\s+Illuminate\\\\Notifications\\\\Notifiable;\s*' .
            'use\s+Yarm\\\\Yarm\\\\Traits\\\\Users4Yarm;/s',
            "use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;\n" .
            "use Illuminate\\Foundation\\Auth\\User as Authenticatable;\n" .
            "use Illuminate\\Notifications\\Notifiable;\n" .
            "use Laravel\\Sanctum\\HasApiTokens;\n" .
            "use Yarm\\Yarm\\Traits\\Users4Yarm;",
            $contents,
            1
        );

        if ($updated === null) {
            $updated = $contents;
        }

        $updated = preg_replace_callback(
            '/class\s+\w+[^{]*\{[\s\S]*?^(\s*use\s+)([^;]+)(;)/m',
            function (array $matches): string {
                $traits = array_map('trim', explode(',', $matches[2]));
                $traits = array_values(array_filter($traits, fn ($trait) => $trait !== ''));
                $preferred = ['HasApiTokens', 'HasFactory', 'Notifiable', 'Users4Yarm'];
                $ordered = [];

                foreach ($preferred as $trait) {
                    if (in_array($trait, $traits, true)) {
                        $ordered[] = $trait;
                    }
                }

                foreach ($traits as $trait) {
                    if (!in_array($trait, $ordered, true)) {
                        $ordered[] = $trait;
                    }
                }

                $replacement = $matches[1].implode(', ', $ordered).$matches[3];

                return str_replace($matches[1].$matches[2].$matches[3], $replacement, $matches[0]);
            },
            $updated,
            1
        );

        return $updated ?? $contents;
    }

    private function patchAppController(string $contents): ?string
    {
        $updated = preg_replace(
            '/namespace\s+App\\\\Http\\\\Controllers;\s*/',
            "namespace App\\Http\\Controllers;\n\nuse Illuminate\\Foundation\\Auth\\Access\\AuthorizesRequests;\nuse Illuminate\\Foundation\\Validation\\ValidatesRequests;\nuse Illuminate\\Routing\\Controller as BaseController;\n\n",
            $contents,
            1
        );

        if ($updated === null) {
            return null;
        }

        $updated = preg_replace(
            '/abstract\s+class\s+Controller\s*(?:extends\s+[^{\s]+)?\s*\{[\s\S]*?\}/',
            "abstract class Controller extends BaseController\n{\n    use AuthorizesRequests, ValidatesRequests;\n}",
            $updated,
            1
        );

        if ($updated === null || $updated === $contents) {
            return null;
        }

        return $updated;
    }

    private function patchBootstrapApp(string $contents): ?string
    {
        $updated = preg_replace(
            '/^\s*api:\s*__DIR__\s*\.\s*[\'"]\/\.\.\/routes\/api\.php[\'"],\R/m',
            '',
            $contents,
            1
        );

        if ($updated === null || $updated === $contents) {
            return null;
        }

        return $updated;
    }
}
