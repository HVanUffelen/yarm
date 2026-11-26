# YARM package integration guide (internal orientation)

> **Internal working reference:** This guide helps the documentation assistant
> and maintainers understand how optional packages communicate with YARM Core.
> Use it to verify package behavior and then write separate, understandable
> user documentation about each package's purpose, installation,
> configuration, permissions, workflows, interactions, and limitations.
> Users do not need these implementation details to operate YARM.

YARM is a Laravel package and can be extended by other Composer packages. This
technical reference explains how an optional package connects without
modifying YARM core. It covers package discovery, installation, user-interface
slots, data hooks, specialized registries, and replaceable services.

Use the most specific extension point available. The specialized registries
have stronger contracts than generic hooks and are easier to test:

- [Presentation extensions](PRESENTATION_EXTENSIONS.md) for reference detail
  views and citation styles;
- [Import profile extensions](IMPORT_PROFILE_EXTENSIONS.md) for source-specific
  import rules and name-authority identifiers;
- `ExtensionRegistry` for capabilities, filters, handlers, user relations,
  Blade slots, and package publishers;
- `SearchIndex` and `LanguageDetector` for complete service implementations.

The classes and hook names documented here form YARM's package extension API.
Other controllers, services, models, routes, views, and events are internal
unless another public document says otherwise. A package may use Laravel's
standard facilities, but it should not rely on undocumented YARM internals.

## Package skeleton

A small extension can use this layout:

```text
composer.json
src/
|-- ExampleServiceProvider.php
|-- config/example.php
|-- database/migrations/
|-- resources/views/
`-- public/
tests/
```

Declare YARM as a dependency and let Laravel discover the service provider:

```json
{
    "name": "example/yarm-example",
    "type": "library",
    "require": {
        "php": "^8.4",
        "yarm/yarm": "<compatible version constraint>"
    },
    "autoload": {
        "psr-4": {
            "Example\\YarmExample\\": "src/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "Example\\YarmExample\\ExampleServiceProvider"
            ]
        }
    }
}
```

Replace the placeholder constraint with the lowest YARM release that contains
every API used by the package. Test the upper end of the constraint before
claiming compatibility with a new major release.

The provider registers Laravel resources and YARM extensions:

```php
<?php

namespace Example\YarmExample;

use Illuminate\Support\ServiceProvider;
use Yarm\Yarm\Services\ExtensionRegistry;

class ExampleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/example.php', 'yarm-example');
    }

    public function boot(ExtensionRegistry $extensions): void
    {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'yarm-example');

        $this->publishes([
            __DIR__.'/public' => public_path('vendor/yarm-example'),
        ], 'yarm-example-assets');

        $extensions->enable('example-feature');
        $extensions->view(
            'reference.details.after',
            'yarm-example::reference.extra',
        );
        $extensions->assetPublisher(self::class, 'yarm-example-assets');
    }
}
```

Run `composer dump-autoload` while developing a local package. A host
application normally discovers the provider during `composer install` or
`composer update`.

## Installation and assets

YARM provides two integration commands:

```bash
php artisan yarm:install
php artisan yarm:assets
```

`yarm:install` publishes core installation files and every extension publisher
registered with `installerPublisher()`. It does not overwrite existing files
unless the operator passes `--force`.

`yarm:assets` force-refreshes core public assets and every extension publisher
registered with `assetPublisher()`. Register only files that are safe to
refresh during a deployment.

```php
$this->publishes([
    __DIR__.'/config/example.php' => config_path('yarm-example.php'),
], 'yarm-example-install');

$this->publishes([
    __DIR__.'/public' => public_path('vendor/yarm-example'),
], 'yarm-example-assets');

$extensions->installerPublisher(self::class, 'yarm-example-install');
$extensions->assetPublisher(self::class, 'yarm-example-assets');
```

The older `publisher()` method is an alias for `installerPublisher()`. New
packages should use the explicit method name.

Load migrations with Laravel's `loadMigrationsFrom()` or publish them through
an installer tag. Data installers and seeders must be idempotent: update an
existing row identified by a stable key, create it only when absent, and keep
existing IDs and relations intact. Do not put mutable controlled data in a
schema migration.

## ExtensionRegistry

Resolve `Yarm\Yarm\Services\ExtensionRegistry` from the container or inject it
into a provider's `boot()` method. It is a singleton, so registrations made by
discovered providers are available throughout the request and in Artisan
commands.

### Capabilities and options

A capability tells YARM or another package that a feature is available:

```php
$extensions->enable('example-feature', ['mode' => 'compact']);

if ($extensions->enabled('example-feature')) {
    $mode = $extensions->option('example-feature', 'mode', 'standard');
}
```

Use a stable, package-specific capability name. The capabilities currently
recognized by YARM core are:

| Capability | Option | Meaning |
| --- | --- | --- |
| `reading-list` | none | Enables the reading-list integration points. |
| `name-administration` | `restricted` | Overrides whether name administration is restricted. |

Optional packages may publish their own capabilities, such as
`reference-comments`, for coordination with other packages. Document those
names in the package that owns them.

### Filters

A filter transforms a value and passes the result to the next callback:

```php
$extensions->filter(
    'citation.info',
    static function (array $info, object $reference): array {
        $info['example'] = ['label' => 'Example', 'value' => $reference->id];

        return $info;
    },
    priority: 10,
);
```

Callbacks run in ascending priority order. The value returned by one callback
becomes the first argument of the next. Always return the documented value
type, even when the package makes no change.

| Filter hook | Initial value | Additional arguments | Return value |
| --- | --- | --- | --- |
| `admin-table.data` | table data | model name, edit flag | table data |
| `citation.info` | citation information array | reference | array |
| `document.render-archive` | rendered HTML string | file data and rendered document fragments | string |
| `file.website-visible` | `true` | file | boolean |
| `import.keyword-derivation` | `['codes' => [], 'evidence' => []]` | normalized keywords, source profile, phase (`profile` or `legacy`) | array with the same keys |
| `import.run.back-url` | default URL | import run | URL string |
| `import.translation-group-sources` | source configuration array | none | array |
| `reading-list.count` | `0` | user | integer |
| `reference.columns` | relation-table/column map | none | array |
| `reference.deleting` | `null` | reference being deleted | pass-through value |
| `reference.highest-related-id` | highest core-related ID | none | integer |
| `repository.citation-details` | prepared citation data | repository URLs | array |
| `repository.download-links` | prepared download data | repository record, reference ID | array |
| `repository.identifier-record` | prepared identifier record | licences, identifier type, identifier data, index | array |

`import.keyword-derivation` (from v0.8.68) lets a package add keyword codes
during an import. It runs twice: in the phase `profile` before the rules of the
profile's `keyword_derivation_rules`, and in the phase `legacy` after them, with
the codes and evidence found so far. Core itself adds no project-specific codes.

`reference.deleting` is intended for package cleanup before a reference is
deleted. A callback should complete its cleanup and return the value it
received. `reference.columns` lets a package add relation tables that YARM must
consider when cleaning or allocating reference IDs.

### First-response handlers

A handler answers a request that one package may choose to handle:

```php
$extensions->handle(
    'reading-list.remove-file',
    static function (int $fileId): mixed {
        return app(ReadingListService::class)->removeFile($fileId) ?: null;
    },
    priority: 10,
);
```

Handlers run in ascending priority order. YARM stops at the first result that
is not `null`. Return `null` when a handler does not apply, so the next handler
or the core fallback can run. A meaningful `false`, `0`, or empty array counts
as an answer and stops resolution.

| Handler hook | Arguments | Non-null result |
| --- | --- | --- |
| `admin-table.fetch` | model name, search text | response for the table request |
| `admin-table.index-query` | model name, model instance, page size | custom index query/result |
| `admin-table.model` | model name | array containing `model` and `view` |
| `admin-table.search-query` | model name, model instance, search text, page size | custom search query/result |
| `document.convert-archive` | request, file to convert | conversion response |
| `document.convert-tei` | request, file to convert | conversion response |
| `document.xml-to-html` | filename | rendered HTML or status string |
| `import.metadata-repair` | reference, profile configuration, source | truthy value when handled |
| `import.request` | HTTP request | import response |
| `import.translation-candidate` | import data, profile configuration, source | candidate result array |
| `reading-list.remove-file` | file ID | handling result |
| `reference.preload-citation-list-flags` | reference collection or paginator | any non-null completion result |

The admin-table and document hooks are lower-level integration points. Verify
their argument and result shapes against the compatible YARM version and cover
them with an integration test.

### Broadcast actions

An action notifies every registered extension without combining return values:

```php
$extensions->action(
    'reference.persisted',
    static function (array $context): void {
        app(ExampleReferenceProjection::class)->synchronize($context['ref_id']);
    },
    priority: 10,
);
```

Callbacks run in ascending priority order. Exceptions are not suppressed, so a
listener must complete its same-database work synchronously or record its own
recoverable failure before returning. External authority and network work
belongs in a queued job started by the listener.

| Action | Context |
| --- | --- |
| `reference.persisted` | `ref_id`, `operation`, `origin`, changed-field and relation hints, actor ID, correlation ID |
| `reference.merged` | retained reference ID, retired reference ID, actor ID |

`reference.persisted` runs once after a successful Core create or update path
has finished its synchronous relation writes and the final reference can be
reloaded. Operations are `created` or `updated`; origins currently include
`interactive`, `interactive-copy`, `api`, `batch-api`, `import`, and
`duplicate-merge`. Hint arrays may be empty, so listeners must be able to
synchronize from the complete current aggregate. `reference.merged` runs after
relation transfer and deletion of the retired record; merge listeners should
use both identifiers rather than infer replacement from deletion.

### Blade view slots

Register a namespaced Blade view to add interface content:

```php
$extensions->view(
    'navbar.primary',
    'yarm-example::navigation.link',
    priority: 20,
);
```

Views render in ascending priority order. A slot includes the registered view
with the variables available at that location, so each view must tolerate
optional data and must enforce its own authorization checks.

| Slot | Location |
| --- | --- |
| `layout.scripts` | End of the main application layout |
| `navbar.primary` | Primary navigation |
| `navbar.admin-tables` | Administration tables menu |
| `navbar.admin-tools` | Administration tools menu |
| `home.options-summary` | User-option summary |
| `home.option-control` | User-option controls |
| `home.sidebar` | Home-page sidebar |
| `search.sidebar` | Search sidebar |
| `reference.details.tools` | Reference detail tools |
| `reference.details.after` | After reference details |
| `reference.form.publisher.after` | After the publisher and edition row in create, edit, and duplicate-review forms; exposes `$ref` and `$formMode` |
| `files.controls` | File controls in the edit form |
| `citation.details` | Citation detail area |
| `citation.actions` | Citation actions |
| `citation.info-modal-actions` | Citation information modal actions |

Do not override a core Blade file merely to insert package controls. A slot is
less likely to conflict with upgrades and with other installed packages.

### Dynamic user relations

An extension can ask YARM's web middleware to eager-load an Eloquent relation
defined on the host application's `User` model:

```php
$extensions->relation('readingLists');
```

The package remains responsible for defining the relation, usually through a
trait added to the host user model. Register only real relation method names;
an invalid name will cause user requests to fail during relation loading.

## Specialized registries

### Reference detail views and citation styles

Use `ReferenceDetailViewRegistry` to select and optionally enrich the detail
view for a reference. Matching profiles resolve by descending priority; at the
same priority, the most recently registered profile wins. The fallback is
`yarm::ydbviews.details.details`.

Use `CitationStyleRegistry` to map a case-insensitive database style name to a
Blade view. A lower-priority definition cannot replace a higher-priority one;
at equal priority, the later registration wins. Unregistered styles use
`yarm::ydbviews.styles.format_as_<lowercase-style>`.

The complete contracts and examples are in
[Presentation extensions](PRESENTATION_EXTENSIONS.md).

### Import profiles and authority identifiers

`ImportProfileRegistry` registers declarative source profiles. Higher priority
wins and the later registration wins at equal priority. Host configuration is
applied after registered defaults. Use `ImportProfileService` when consuming a
profile.

`NameAuthorityIdentifierRegistry` describes fields that map to VIAF source
namespaces. Its `register()` method accepts the field, VIAF source, content
prefix, extraction mode (`content` or `nsid`), and priority. `all()` returns
definitions in descending priority order. Core registers `ISNI_id` by default.

See [Import profile extensions](IMPORT_PROFILE_EXTENSIONS.md) for examples and
the profile rules supported by core.

### Statistics providers

`StatisticsProviderRegistry` lets packages add values to a named statistics
context:

```php
use Yarm\Yarm\Services\StatisticsProviderRegistry;

$statistics->register(
    'dlbt',
    static fn (array $values): array => [
        ...$values,
        'example_count' => Example::query()->count(),
    ],
    priority: 10,
);
```

Providers run in descending priority order. At equal priority, they run in
registration order. Each provider must return the full array for the next
provider.

## Replaceable services

Packages that supply search or language detection should implement the core
contract and bind it in their service provider's `register()` method:

```php
use Yarm\Yarm\Contracts\LanguageDetector;
use Yarm\Yarm\Contracts\SearchIndex;

public function register(): void
{
    $this->app->singleton(SearchIndex::class, ExampleSearchIndex::class);
    $this->app->singleton(LanguageDetector::class, ExampleLanguageDetector::class);
}
```

YARM binds null implementations only when no package has already bound these
contracts.

`SearchIndex` requires availability and enabled-state checks, reference and
file indexing/removal, structured search through `SearchIndexQuery`, citation
and detected-language lookups, and file-content search. Implement every method
in `Yarm\Yarm\Contracts\SearchIndex` and return the declared type even when the
backend is unavailable.

`LanguageDetector` requires:

```php
public function available(): bool;
public function infer(array $texts): array;
```

Network-backed implementations should use timeouts, report an unavailable
backend through `available()`, avoid logging credentials or document contents,
and include failure-path tests.

## Laravel facilities

An extension may also use normal Laravel package features:

- routes, controllers, middleware, policies, and commands;
- namespaced views and translations;
- package configuration merged with `mergeConfigFrom()`;
- migrations, seeders, models, queues, and scheduled jobs;
- public assets published under a package-specific path.

Choose unique route names, configuration keys, database table names, view
namespaces, publish tags, and asset directories. Protect routes with the same
authentication and authorization expectations as the surrounding YARM screen.
Do not place secrets in published configuration or browser assets.

YARM core must not import classes from an optional package, inspect its
configuration, or detect it with `class_exists()`. Composer and Laravel package
discovery determine whether an optional provider runs. This keeps core usable
when any extension is absent.

## Testing a package

Test the package against a real compatible YARM installation. At minimum,
verify:

1. Composer discovers the provider in a clean Laravel application.
2. Installers and seeders can run twice without duplicate rows or lost IDs.
3. Registered views render with representative data and enforce permissions.
4. Filters return the documented type and compose with another callback.
5. Handlers return `null` when they do not apply and stop resolution when they
   do apply.
6. Priority and fallback behavior matches the registry contract.
7. Package migrations work on an empty database and on the previous release.
8. `yarm:install` and `yarm:assets` publish the intended files.
9. Uninstalling or disabling the package leaves YARM usable.

YARM itself contains focused unit tests for `ExtensionRegistry`,
`CitationStyleRegistry`, `ReferenceDetailViewRegistry`,
`ImportProfileRegistry`, and `NameAuthorityIdentifierRegistry`. Use those tests
as examples for package-level contract tests.

## Compatibility and changes

Treat the following as public extension-API changes:

- registry method signatures;
- callback arguments and return values;
- hook, capability, context, and slot names;
- priority, fallback, and stop-resolution behavior;
- methods on `SearchIndex` and `LanguageDetector`;
- installation and asset publisher behavior.

Changing one of these requires release notes and, when compatibility cannot be
preserved, a deprecation period or a new major version. Package maintainers
should state the supported YARM range in `composer.json`, run tests against
that range, and document any installation or removal steps.

`ImportController::addIdToDLITGroup()` is deprecated from v0.8.68. Use
`ImportTranslationGroupService::linkConfiguredGroups()` instead.

## Reference implementations

The following packages show the extension APIs in working code:

| Package | Examples |
| --- | --- |
| `yarm/tieck` | Reference detail and citation-style registries; installer publisher |
| `yarm/embed` | Configuration publishing, web middleware, routes, and an Artisan command |
| Elasticsearch package | `SearchIndex` and `LanguageDetector` bindings |
| PHAIDRA package | Repository filters, view slots, statistics provider, assets |
| Bookshelf package | Capability, user relation, filters, handlers, view slots, assets |
| Comments package | Capability, admin-table handlers, cleanup filters, views, migrations |
| iConTxt package | Reference columns, citation/file/import hooks, views, installer and assets |

Core contract behavior is covered by `ExtensionRegistryTest`,
`CitationStyleRegistryTest`, `ReferenceDetailViewRegistryTest`,
`ImportProfileRegistryTest`, and `NameAuthorityIdentifierRegistryTest` in
YARM's `tests/Unit` directory.
