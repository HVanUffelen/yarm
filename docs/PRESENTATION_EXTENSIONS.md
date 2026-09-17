# Presentation extensions

Optional packages can select a custom reference detail view and provide
custom citation style views without changing YARM core.

## Reference detail profiles

Resolve `ReferenceDetailViewRegistry` from Laravel's container and register a
profile from the package service provider's `boot()` method:

```php
use Yarm\Yarm\Services\ReferenceDetailViewRegistry;

$this->app->make(ReferenceDetailViewRegistry::class)->register(
    key: 'example',
    view: 'example::details.reference',
    supports: static fn (object $reference, array $data): bool =>
        $reference->groups->contains('name', 'Example'),
    enrich: static fn (object $reference, array $data): array => [
        ...$data,
        'example_label' => 'Example presentation',
    ],
    priority: 100,
);
```

The support callback receives the reference and its prepared presentation
data. The optional enrichment callback must return the data array passed to
the selected Blade view. Matching profiles are resolved by descending
priority. If priorities are equal, the most recent registration wins. When no
profile matches, YARM uses `yarm::ydbviews.details.details`.

Registering an existing key replaces that registration. Package keys should
therefore be stable and unique.

## Citation styles

Register the database style name and its complete Blade view name with
`CitationStyleRegistry`:

```php
use Yarm\Yarm\Services\CitationStyleRegistry;

$this->app->make(CitationStyleRegistry::class)->register(
    style: 'EXAMPLE',
    view: 'example::styles.citation',
    priority: 100,
);
```

Style lookup is case-insensitive. The highest-priority registration for a
style wins; at equal priority, the later registration replaces the earlier
view. This makes package selection independent of service-provider boot order
without depending on service-provider boot order. Optional presentation
profiles and their database setup belong in their packages. Unregistered
styles retain the existing convention:
the style `Chicago` resolves to
`yarm::ydbviews.styles.format_as_chicago`.

The package must load its view namespace before a registered view is rendered.
Laravel package discovery may register the provider automatically through the
package's `composer.json`.
