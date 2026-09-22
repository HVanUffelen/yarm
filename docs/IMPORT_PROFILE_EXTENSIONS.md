# Import profile extension packages

YARM resolves source-specific import behavior through
`Yarm\Yarm\Services\ImportProfileRegistry`. Optional packages can register
profiles without adding their source names or configuration to YARM core.

Register package defaults from the package service provider's `boot` method:

```php
use Yarm\Yarm\Services\ImportProfileRegistry;
use Yarm\Yarm\Services\NameAuthorityIdentifierRegistry;

public function boot(
    ImportProfileRegistry $profiles,
    NameAuthorityIdentifierRegistry $authorityIdentifiers,
): void
{
    $profiles->register('CATALOG', [
        'aliases' => ['catalog'],
        'source_library' => 'Data imported from Catalog',
        'keyword_import' => true,
        'series_title_volume_delimiter' => ':',
        'duplicate_check' => [
            'source_library_id_patterns' => [[
                'contains' => 'CATALOG-ID',
                'patterns' => ['/CATALOG-ID:\s*(\w+)/'],
            ]],
        ],
    ], priority: 100);

    $authorityIdentifiers->register(
        'CATALOG_id',
        'VIAF-SOURCE',
        'VIAF-PREFIX',
        priority: 100,
    );
}
```

The key must be non-empty and the profile must be an array. Register several
profiles with `registerMany()`. A higher-priority registration wins; at the
same priority, the later registration replaces the earlier definition.

Host applications can override registered defaults through
`yarm-import.profiles`. Overrides are merged recursively after all registered
defaults, so deployment-specific settings remain authoritative:

```php
'profiles' => [
    'CATALOG' => [
        'group' => 'Local catalog group',
    ],
],
```

Profile consumers should use `ImportProfileService`. It resolves keys, source
library names and aliases, supplies the `general` fallback, and exposes the
configured source keys used by the import form.

Profiles can provide declarative rules for title and series splitting, genre
and literature classification, duplicate source identifiers, record filters,
translation evidence, existing-record updates, MARC 035 shelf-location
mapping, identifier downloads, language repair, and post-import integrations.
Core executes these rules without knowing the profile key or source name.

Use `NameAuthorityIdentifierRegistry` when an imported identifier maps to a
VIAF source namespace. `register()` accepts the YARM name field, VIAF source
code, VIAF response content prefix, and an optional extraction mode of
`content` or `nsid`. An optional priority controls which identifier is tried
first when a name has several registered identifiers.

Package tests should cover the canonical source label, aliases, profile rules,
the general fallback, and application overrides for any setting that is
expected to vary by deployment.
