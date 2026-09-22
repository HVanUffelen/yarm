# Import profile extension packages

YARM resolves source-specific import behavior through
`Yarm\Yarm\Services\ImportProfileRegistry`. Optional packages can register
profiles without adding their source names or configuration to YARM core.

Register package defaults from the package service provider's `boot` method:

```php
use Yarm\Yarm\Services\ImportProfileRegistry;

public function boot(ImportProfileRegistry $profiles): void
{
    $profiles->register('CATALOG', [
        'aliases' => ['catalog'],
        'source_library' => 'Data imported from Catalog',
        'keyword_import' => true,
    ], priority: 100);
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

Package tests should cover the canonical source label, aliases, profile rules,
the general fallback, and application overrides for any setting that is
expected to vary by deployment.
