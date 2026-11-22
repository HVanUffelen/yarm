<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReferenceDataResolver
{
    private const CACHE_PREFIX = 'yarm.reference-data.ids.';

    private const CANONICAL_LANGUAGE_NAMES_BY_SHARED_CODE = [
        'dut' => ['dutch'],
        'pap' => ['papiamento', 'papiamento (aruba)'],
    ];

    private const LANGUAGE_ALIASES = [
        'dutch (suriname)' => 'dut',
        'papiamentu' => 'pap',
        'papiamento (aruba)' => 'pap',
        'papiamentu (curaçao/bonaire)' => 'pap',
    ];

    private const LOOKUPS = [
        'status' => ['table' => 'statuses', 'key' => 'name'],
        'role' => ['table' => 'roles', 'key' => 'name'],
        'language' => ['table' => 'languages', 'key' => 'code'],
        'identifier_type' => ['table' => 'identifier_types', 'key' => 'name'],
        'type' => ['table' => 'types', 'key' => 'name'],
        'genre' => ['table' => 'genres', 'key' => 'name'],
        'license' => ['table' => 'licenses', 'key' => 'name'],
        'format' => ['table' => 'formats', 'key' => 'name'],
        'style' => ['table' => 'styles', 'key' => 'name'],
        'user_role' => ['table' => 'roles4users', 'key' => 'slug'],
    ];

    public function statusId(int|string|null $name): ?int
    {
        return $this->resolve('status', $name);
    }

    public function roleId(int|string|null $name): ?int
    {
        return $this->resolve('role', $name);
    }

    public function languageId(int|string|null $code): ?int
    {
        return $this->resolve('language', $code);
    }

    public function identifierTypeId(int|string|null $name): ?int
    {
        return $this->resolve('identifier_type', $name);
    }

    public function typeId(int|string|null $name): ?int
    {
        return $this->resolve('type', $name);
    }

    public function genreId(int|string|null $name): ?int
    {
        return $this->resolve('genre', $name);
    }

    public function licenseId(int|string|null $name): ?int
    {
        return $this->resolve('license', $name);
    }

    public function formatId(int|string|null $name): ?int
    {
        return $this->resolve('format', $name);
    }

    public function styleId(int|string|null $name): ?int
    {
        return $this->resolve('style', $name);
    }

    public function userRoleId(int|string|null $slug): ?int
    {
        return $this->resolve('user_role', $slug);
    }

    /**
     * Numeric values represent already-resolved local IDs used inside the
     * application. Portable configuration must use semantic strings, which
     * are resolved case-insensitively.
     */
    public function resolve(string $kind, int|string|null $value): ?int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (is_int($value) || (is_string($value) && ctype_digit(trim($value)))) {
            $id = (int) $value;

            return $id > 0 ? $id : null;
        }

        $definition = self::LOOKUPS[$kind] ?? null;
        if ($definition === null) {
            throw new InvalidArgumentException("Unknown reference-data kind [{$kind}].");
        }

        $map = $this->map($kind, $definition);
        $name = $this->normalize((string) $value);
        $id = $map[$name] ?? null;
        if ($id === null && $kind === 'type' && in_array($name, ['webpage', 'website'], true)) {
            $id = $map[$name === 'webpage' ? 'website' : 'webpage'] ?? null;
        }
        return $id;
    }

    public function ids(string $kind, array $values): array
    {
        return collect($values)
            ->map(fn ($value) => $this->resolve($kind, $value))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public static function clear(?string $kind = null): void
    {
        if ($kind !== null) {
            Cache::forget(self::CACHE_PREFIX.$kind);
            Cache::forget(ReferenceDataCacheKey::for('ids.'.$kind));

            return;
        }

        foreach (array_keys(self::LOOKUPS) as $lookupKind) {
            Cache::forget(self::CACHE_PREFIX.$lookupKind);
            Cache::forget(ReferenceDataCacheKey::for('ids.'.$lookupKind));
        }
    }

    private function map(string $kind, array $definition): array
    {
        if ($kind === 'language') {
            return $this->languageMap($definition);
        }

        return Cache::rememberForever(ReferenceDataCacheKey::for('ids.'.$kind), function () use ($definition): array {
            return DB::table($definition['table'])
                ->whereNotNull($definition['key'])
                ->orderBy('id')
                ->get(['id', $definition['key']])
                ->mapWithKeys(fn ($row) => [
                    $this->normalize((string) $row->{$definition['key']}) => (int) $row->id,
                ])
                ->all();
        });
    }

    private function languageMap(array $definition): array
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for('ids.language'), function () use ($definition): array {
            $rows = DB::table($definition['table'])
                ->whereNotNull('name')
                ->orderBy('id')
                ->get(['id', 'name', 'code']);

            $map = [];
            foreach ($rows as $row) {
                $map[$this->normalize((string) $row->name)] = (int) $row->id;
            }

            foreach ($rows->groupBy(fn ($row) => $this->normalize((string) $row->code)) as $code => $matches) {
                if ($code === '') {
                    continue;
                }

                if ($matches->count() === 1) {
                    $map[$code] = (int) $matches->first()->id;
                    continue;
                }

                $canonicalNames = self::CANONICAL_LANGUAGE_NAMES_BY_SHARED_CODE[$code] ?? null;
                $canonical = $canonicalNames === null
                    ? null
                    : $matches->first(fn ($row) => in_array(
                        $this->normalize((string) $row->name),
                        $canonicalNames,
                        true
                    ));

                if ($canonical !== null) {
                    $map[$code] = (int) $canonical->id;
                    if ($code === 'pap') {
                        $map['papiamento'] = (int) $canonical->id;
                        $map['papiamentu'] = (int) $canonical->id;
                    }
                }
            }

            foreach (self::LANGUAGE_ALIASES as $alias => $canonicalCode) {
                if (isset($map[$canonicalCode])) {
                    $map[$alias] = $map[$canonicalCode];
                }
            }

            return $map;
        });
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}
