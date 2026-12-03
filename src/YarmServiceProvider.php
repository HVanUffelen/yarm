<?php

namespace Yarm\Yarm;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Throwable;
use Yarm\Yarm\Console\CleanupImporterNotesCommand;
use Yarm\Yarm\Console\CreateAdminCommand;
use Yarm\Yarm\Console\InstallCommand;
use Yarm\Yarm\Console\PublishAssetsCommand;
use Yarm\Yarm\Console\Language\AuditLegacyLocaleFormsCommand;
use Yarm\Yarm\Console\Language\ReviewTitleLanguagesCommand;
use Yarm\Yarm\Console\Language\SyncLocaleLanguagesCommand;
use Yarm\Yarm\Console\RecheckPdfReadableCommand;
use Yarm\Yarm\Services\ImportLanguageRepairService;
use Yarm\Yarm\Services\ImportNoteService;
use Yarm\Yarm\Services\ImportProfileRegistry;
use Yarm\Yarm\Services\NameAuthorityIdentifierRegistry;
use Yarm\Yarm\Services\ImportProfileService;
use Yarm\Yarm\Services\Language\TitleLanguageReviewService;
use Yarm\Yarm\Middleware\LoadUserRelations;
use Yarm\Yarm\Middleware\EnsureWebUserEnabled;
use Yarm\Yarm\Middleware\SetUserLanguage;
use Yarm\Yarm\Services\ReferenceDataCache;
use Yarm\Yarm\Services\CitationStyleRegistry;
use Yarm\Yarm\Services\ReferenceDetailViewRegistry;
use Yarm\Yarm\Services\StatisticsProviderRegistry;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Contracts\LanguageDetector;
use Yarm\Yarm\Contracts\SearchIndex;
use Yarm\Yarm\Services\NullLanguageDetector;
use Yarm\Yarm\Services\NullSearchIndex;

class YarmServiceProvider extends ServiceProvider
{
    public function boot()
    {
        \Illuminate\Support\Facades\Http::globalMiddleware(app(\Yarm\Yarm\Services\ViafRequestBudget::class)->middleware());
        $this->app->afterResolving(\Illuminate\Console\Scheduling\Schedule::class, function ($schedule) {
            if (config('yarm-gnd.enabled',false) && config('yarm-gnd.schedule_retries',true)) {
                $schedule->command('yarm:retry-gnd',['--limit'=>config('yarm-gnd.retry_batch_size',25)])
                    ->everyFiveMinutes()->withoutOverlapping();
            }
            if (config('yarm-viaf.enabled') && config('yarm-viaf.lookups_enabled', true) && config('yarm-viaf.schedule_retries', true)) {
                $schedule->command('yarm:retry-viaf', ['--limit'=>config('yarm-viaf.retry_batch_size', 25)])
                    ->everyMinute()->withoutOverlapping(30);
            }
        });
        $this->bootstrapYarm();

        $this->loadRoutesFrom(__DIR__ . '/routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        $this->loadViewsFrom(__DIR__ . '/views', 'yarm');
        $this->loadTranslationsFrom(__DIR__ . '/lang', 'yarm');
        $this->loadPackageJsonTranslations('yarm', [
            __DIR__ . '/lang',
            lang_path(),
        ]);
        $this->publishes([
            __DIR__ . '/config/yarm.php' => config_path('yarm.php'),
            __DIR__ . '/config/yarm-import.php' => config_path('yarm-import.php'),
        ], 'yarm');

        $this->publishes([
            __DIR__.'/public' => public_path(),
        ], 'public');

        $this->publishes([
            __DIR__ . '/YARMDBUploads' => storage_path('app/' . trim(config('yarm.uploads_root', 'YARMDBUploads'), '/\\')),
        ], 'storage');

        $this->publishes([
            __DIR__ . '/database/migrations' => database_path('migrations'),
            __DIR__ . '/database/seeders' => database_path('seeders'),
        ], 'database');

        $this->publishes([
            __DIR__ . '/resources/sass' => resource_path('sass'),
            __DIR__ . '/resources/js' => resource_path('js'),
            __DIR__ . '/lang' => lang_path(),
        ], 'resources');

        $this->publishes([
            __DIR__.'/Includes' => app_path('Includes'),
        ], 'app');

        $this->publishes([
            __DIR__ . '/stubs/YarmHostAppServiceProvider.php.stub' => app_path('Providers/YarmHostAppServiceProvider.php'),
        ], 'providers');

        $this->publishes([
            __DIR__ . '/stubs/yarm-queue.service.stub' => base_path('yarm-queue.service.example'),
        ], 'queue-worker');

        $this->publishes([
            __DIR__ . '/stubs/yarm-windows-tasks.ps1.stub' => base_path('yarm-windows-tasks.ps1'),
        ], 'windows-tasks');

        if ($this->app->runningInConsole()) {
            $this->commands([
                \Yarm\Yarm\Console\BulkImportCommand::class,
                InstallCommand::class,
                PublishAssetsCommand::class,
                CreateAdminCommand::class,
                CleanupImporterNotesCommand::class,
                \Yarm\Yarm\Console\RetryViafNamesCommand::class,
                \Yarm\Yarm\Console\RetryGndPersonsCommand::class,
                \Yarm\Yarm\Console\PrepareViafLedgerCommand::class,
                \Yarm\Yarm\Console\ConfigureViafCommand::class,
                \Yarm\Yarm\Console\ConfigureGndCommand::class,
                \Yarm\Yarm\Console\PrepareGndLedgerCommand::class,
                AuditLegacyLocaleFormsCommand::class,
                RecheckPdfReadableCommand::class,
                ReviewTitleLanguagesCommand::class,
                SyncLocaleLanguagesCommand::class,
            ]);
        }


    }

    private function bootstrapYarm(): void
    {
        Paginator::useBootstrap();
        $router = $this->app->make(Router::class);
        $router->pushMiddlewareToGroup('web', EnsureWebUserEnabled::class);
        $router->pushMiddlewareToGroup('web', LoadUserRelations::class);
        $router->pushMiddlewareToGroup('web', SetUserLanguage::class);

        $this->registerRateLimiters();
        $this->registerRefsPolicies();

        try {
            if (!class_exists(ReferenceDataCache::class)) {
                throw new \RuntimeException('ReferenceDataCache class is not available.');
            }

            $reference = ReferenceDataCache::all();
        } catch (Throwable $e) {
            if (!app()->runningInConsole() && !app()->environment('testing')) {
                throw $e;
            }

            $reference = [
                'roles' => collect(),
                'types' => collect(),
                'styles' => collect(),
                'formats' => collect(),
                'groups' => collect(),
                'languages' => collect(),
                'genres' => collect(),
                'statuses' => collect(),
                'licenses' => collect(),
                'identifierTypes' => collect(),
            ];
        }

        view()->share([
            'cachedRoles' => $reference['roles'],
            'cachedTypes' => $reference['types'],
            'cachedStyles' => $reference['styles'],
            'cachedFormats' => $reference['formats'],
            'cachedGroups' => $reference['groups'],
            'cachedLanguages' => $reference['languages'],
            'cachedGenres' => $reference['genres'],
            'cachedStatuses' => $reference['statuses'],
            'cachedLicenses' => $reference['licenses'],
            'cachedIdentifierTypes' => $reference['identifierTypes'],
        ]);
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('yarm-api', function (Request $request) {
            $user = $request->user();

            if ($user?->hasAccess(['admin'])) {
                return Limit::perMinute(400)->by($user->id);
            }

            return Limit::perMinute(60)->by($user?->id ?: $request->ip());
        });
    }

    private function registerRefsPolicies(): void
    {
        Gate::define('admin', fn($user) => $user->hasAccess(['admin']));
        Gate::define('create-ref', fn($user) => $user->hasAccess(['create-ref']));
        Gate::define('edit-ref', fn($user) => $user->hasAccess(['edit-ref']));
        Gate::define('update-ref', fn($user) => $user->hasAccess(['update-ref']));
        Gate::define('delete-ref', fn($user) => $user->hasAccess(['delete-ref']));
        Gate::define('import-ref', fn($user) => $user->hasAccess(['import-ref']));
        Gate::define('export-ref', fn($user) => $user->hasAccess(['export-ref']));
        Gate::define('download-file', fn($user) => $user->hasAccess(['download-file']));
        Gate::define('upload-file', fn($user) => $user->hasAccess(['upload-file']));
        Gate::define('show-imported-records', fn($user) => $user->hasAccess(['show-imported-records']));
        Gate::define('show-denied-records', fn($user) => $user->hasAccess(['show-denied-records']));
        Gate::define('show-only-group-records', fn($user) => $user->hasAccess(['show-only-group-records']));
        Gate::define('modify-own-options', fn($user) => $user->hasAccess(['modify-own-options']));
        Gate::define('show-yarm-files', fn($user) => $user->hasAccess(['show-yarm-files']));
        Gate::define('edit-only-own-ref', fn($user) => $user->hasAccess(['edit-only-own-ref']));
        Gate::define('update-only-own-ref', fn($user) => $user->hasAccess(['update-only-own-ref']));
        Gate::define('delete-only-own-ref', fn($user) => $user->hasAccess(['delete-only-own-ref']));
        Gate::define('edit-only-group-ref', fn($user) => $user->hasAccess(['edit-only-group-ref']));
        Gate::define('update-only-group-ref', fn($user) => $user->hasAccess(['update-only-group-ref']));
        Gate::define('edit-names', fn($user) => $user->hasAccess(['edit-names']));
        Gate::define('delete-only-group-ref', fn($user) => $user->hasAccess(['delete-only-group-ref']));
        Gate::define('make-comments', fn($user) => $user->hasAccess(['make-comments']));
    }

    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/config/yarm.php', 'yarm');
        $this->mergeConfigFrom(__DIR__ . '/config/yarm-import.php', 'yarm-import');
        $this->mergeConfigFrom(__DIR__ . '/config/yarm-viaf.php', 'yarm-viaf');
        $this->mergeConfigFrom(__DIR__ . '/config/yarm-gnd.php', 'yarm-gnd');
        // Published yarm.php files may still read only the legacy setting.
        // Keep the existing UI config key aligned with the effective lookup switch.
        config(['yarm.viaf' => (bool) config('yarm-viaf.lookups_enabled', true)]);
        $this->app->singleton(\Yarm\Yarm\Services\ViafRequestBudget::class);

        if (!$this->app->bound(SearchIndex::class)) {
            $this->app->singleton(SearchIndex::class, NullSearchIndex::class);
        }
        if (!$this->app->bound(LanguageDetector::class)) {
            $this->app->singleton(LanguageDetector::class, NullLanguageDetector::class);
        }

        $this->app->singleton(CitationStyleRegistry::class);
        $this->app->singleton(ReferenceDetailViewRegistry::class);
        $this->app->singleton(StatisticsProviderRegistry::class);
        $this->app->singleton(ExtensionRegistry::class);
        $this->app->singleton(ImportProfileRegistry::class, static function (): ImportProfileRegistry {
            $defaults = require __DIR__ . '/config/yarm-import.php';
            $profiles = $defaults['profiles'] ?? [];

            return new ImportProfileRegistry(is_array($profiles) ? $profiles : []);
        });
        $this->app->singleton(ImportProfileService::class);
        $this->app->singleton(NameAuthorityIdentifierRegistry::class, static function (): NameAuthorityIdentifierRegistry {
            $registry = new NameAuthorityIdentifierRegistry;
            $registry->register('ISNI_id', 'ISNI', 'ISNI', 'nsid');

            return $registry;
        });
        $this->app->singleton(ImportLanguageRepairService::class);
        $this->app->singleton(ImportNoteService::class);
        $this->app->singleton(TitleLanguageReviewService::class);
    }

    protected function loadPackageJsonTranslations(string $slug, array $langPaths): void
    {
        $translator = $this->app['translator'];
        foreach ($langPaths as $langPath) {
            if (!is_dir($langPath)) {
                continue;
            }

            foreach (File::files($langPath) as $fileInfo) {
                $filename = $fileInfo->getFilename();
                if (!preg_match('/^' . preg_quote($slug, '/') . '_(.+)\.json$/', $filename, $matches)) {
                    continue;
                }

                $locale = $matches[1];
                $lines = json_decode(File::get($fileInfo->getPathname()), true);
                if (!is_array($lines)) {
                    continue;
                }

                $baseLines = $this->app['translation.loader']->load($locale, '*', '*');

                /** @noinspection PhpUndefinedFieldInspection */
                \Closure::bind(function () use ($locale, $lines, $baseLines): void {
                    $existing = $this->loaded['*']['*'][$locale] ?? $baseLines;
                    $this->loaded['*']['*'][$locale] = array_replace($existing, $lines);
                }, $translator, get_class($translator))();
            }
        }
    }
}
