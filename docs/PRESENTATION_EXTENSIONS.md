# Presentation extension packages

Optional Laravel packages can add reference presentations and citation styles
without changing YARM core. YARM owns the extension contracts; an optional
package depends on those contracts and registers its behavior from a Laravel
service provider.

The two presentation extension points are:

- `ReferenceDetailViewRegistry`, which selects a detail view for a reference;
- `CitationStyleRegistry`, which maps a database style name to a Blade view.

Both registries are singletons in Laravel's service container. Package
registrations therefore become available everywhere YARM resolves detail views
or citation styles during the request.

## Package setup

Require a YARM release that contains the registry APIs and configure PSR-4
autoloading and Laravel package discovery:

```json
{
    "name": "example/yarm-presentation",
    "type": "library",
    "require": {
        "php": "^8.4",
        "yarm/yarm": "^0.8"
    },
    "autoload": {
        "psr-4": {
            "Example\\YarmPresentation\\": "src/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "Example\\YarmPresentation\\ExampleServiceProvider"
            ]
        }
    }
}
```

Laravel discovers this provider when Composer regenerates its autoloader. The
host application does not need to list a discovered provider manually.

A minimal package can use this layout:

```text
src/
|-- ExampleServiceProvider.php
|-- config/example.php
`-- resources/views/
    |-- details/reference.blade.php
    `-- styles/citation.blade.php
```

## Service-provider registration

Load the package view namespace and register both presentation mappings from
the provider's `boot()` method. Laravel injects the registry instances created
by YARM core:

```php
<?php

namespace Example\YarmPresentation;

use Illuminate\Support\ServiceProvider;
use Yarm\Yarm\Services\CitationStyleRegistry;
use Yarm\Yarm\Services\ReferenceDetailViewRegistry;

class ExampleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/example.php', 'example');
    }

    public function boot(
        ReferenceDetailViewRegistry $detailViews,
        CitationStyleRegistry $citationStyles,
    ): void {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'example');

        $detailViews->register(
            key: 'example-presentation',
            view: 'example::details.reference',
            supports: static function (object $reference, array $data): bool {
                $groups = method_exists($reference, 'relationLoaded')
                    && $reference->relationLoaded('groups')
                    ? $reference->getRelation('groups')
                    : $reference->groups()->get();

                return $groups->contains(
                    'name',
                    config('example.group', 'Example')
                );
            },
            priority: 100,
        );

        $citationStyles->register(
            style: 'EXAMPLE',
            view: 'example::styles.citation',
            priority: 100,
        );
    }
}
```

Use a stable, package-specific registration key and a unique Blade namespace.
The package must load its view namespace before a registered view is rendered.

## Reference detail profiles

`ReferenceDetailViewRegistry::register()` accepts:

| Argument | Purpose |
| --- | --- |
| `key` | Stable unique identifier for the registration |
| `view` | Complete namespaced Blade view |
| `supports` | Callback deciding whether the profile handles a reference |
| `enrich` | Optional callback that adds or changes presentation data |
| `priority` | Selection order when multiple profiles match |

The `supports` callback receives the reference and its prepared presentation
data. It must return a boolean. Keep this callback limited to selection logic;
it should not modify the reference or other application state.

The optional `enrich` callback receives the same arguments and must return the
complete data array that should be passed to the selected view:

```php
enrich: static fn (object $reference, array $data): array => [
    ...$data,
    'example_label' => 'Example presentation',
],
```

Matching profiles are resolved by descending priority. At equal priority, the
most recent registration wins. Registering an existing key replaces that
registration. When no profile matches, YARM renders
`yarm::ydbviews.details.details`.

Presentation selection should depend on reference data or package
configuration. Website authentication, iframe access, and surrounding layout
state are separate concerns.

## Citation styles

`CitationStyleRegistry` maps the style name stored in YARM to a complete Blade
view name:

```php
$citationStyles->register(
    style: 'EXAMPLE',
    view: 'example::styles.citation',
    priority: 100,
);
```

Style lookup is case-insensitive. A higher-priority registration for a style
wins; at equal priority, the later registration replaces the earlier view.
Packages that intentionally override an existing style should use a higher
priority instead of relying on provider boot order.

Unregistered styles retain YARM's existing naming convention. For example,
`Chicago` resolves to `yarm::ydbviews.styles.format_as_chicago`. An optional
package should explicitly register every style view it owns rather than rely
on a view with that core namespace.

## Database setup

If a package adds a selectable citation style, provide an idempotent Artisan
installer for its controlled database row. The installer should:

1. find an existing style by its stable name;
2. update that row in place so its ID and relationships remain intact;
3. create the row only when it is absent;
4. clear `Yarm\Yarm\Services\ReferenceDataCache` after a change;
5. fail clearly when the required YARM tables do not exist.

Mutable installation data does not belong in a schema migration. The host
deployment can run the package installer after `composer install` without
replacing an existing production row.

## Compatibility and package boundaries

The optional package depends on YARM core. YARM core must not import the
package's classes, read its configuration, or conditionally discover it with
`class_exists()`. Composer and Laravel package discovery determine whether the
provider runs.

Declare the lowest compatible YARM release in the package's `composer.json`.
Treat changes to registry method signatures, callback arguments, resolution
order, or fallback behavior as public extension-API changes.

Before uninstalling a citation package, select another active citation style
or disable its database style. Otherwise YARM can still encounter a stored
style name whose package view is no longer installed.

## Tests for an extension package

At minimum, package compatibility tests should verify that:

1. a matching reference resolves to the package detail view;
2. a nonmatching reference resolves to YARM's standard detail view;
3. the registered citation style resolves case-insensitively;
4. the detail and citation views render representative metadata;
5. layout or iframe state does not change presentation selection;
6. the installer preserves an existing style row and is repeatable.

`yarm/tieck` is the reference implementation of these presentation extension
points. Its service provider registers the Tieck group profile and the `TIECK`
citation style, while its installer manages the style row.
