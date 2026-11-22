<?php

namespace Yarm\Yarm\Support;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Roles4user;

trait SeedsReferenceData
{
    /**
     * Add a reference-data row without changing an existing installation.
     *
     * Existing rows keep their IDs and locally configured attributes. Only a
     * missing semantic row is inserted.
     */
    protected function firstOrCreate(string $modelClass, array $attributes): Model
    {
        $identityColumns = match ($modelClass) {
            Language::class => $this->languageIdentityColumns($attributes),
            Roles4user::class => ['slug'],
            Place::class => ['name', 'country'],
            default => ['name'],
        };

        $identity = [];
        foreach ($identityColumns as $column) {
            if (!array_key_exists($column, $attributes)) {
                throw new InvalidArgumentException(
                    "Missing reference-data identity column [{$column}] for [{$modelClass}]."
                );
            }

            $identity[$column] = $attributes[$column];
        }

        $exactQuery = $modelClass::query();
        foreach ($identity as $column => $value) {
            if ($value === null) {
                $exactQuery->whereNull($column);

                continue;
            }

            $exactQuery->where($column, $value);
        }

        $existing = $exactQuery->first();
        if ($existing !== null) {
            return $existing;
        }

        $normalizedQuery = $modelClass::query();
        foreach ($identity as $column => $value) {
            if ($value === null) {
                $normalizedQuery->whereNull($column);

                continue;
            }

            $normalizedQuery->whereRaw(
                "LOWER(TRIM({$column})) = ?",
                [mb_strtolower(trim((string) $value))]
            );
        }

        return $normalizedQuery->first() ?? $modelClass::query()->create($attributes);
    }

    /** @return list<string> */
    private function languageIdentityColumns(array $attributes): array
    {
        $code = mb_strtolower(trim((string) ($attributes['code'] ?? '')));

        if (in_array($code, ['dut', 'pap'], true)) {
            return ['code', 'name'];
        }

        return $code !== '' ? ['code'] : ['name'];
    }
}
