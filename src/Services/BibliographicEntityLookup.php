<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Keyword;

/** Read-only candidate lookups shared with administrative transfers. */
class BibliographicEntityLookup
{
    public function names(string $surname, ?string $firstName, array $identifiers = []): Collection
    {
        return Name::query()->where(function ($query) use ($surname, $firstName, $identifiers): void {
            $query->where(fn ($name) => $name->where('name', $surname)->where('first_name', $firstName));
            foreach ($identifiers as $field => $value) {
                if ($value !== null && trim((string) $value) !== '' && Schema::hasColumn('names', $field)) $query->orWhere($field, $value);
            }
        })->orderBy('id')->get();
    }

    public function keywordTranslations(string $text): Collection
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
        return Keyword::query()->where(function ($query) use ($text, $escaped): void {
            $query->where('translation', $text)
                ->orWhereRaw("translation LIKE ? ESCAPE '!'", [$escaped . ';%'])
                ->orWhereRaw("translation LIKE ? ESCAPE '!'", ['%;' . $escaped])
                ->orWhereRaw("translation LIKE ? ESCAPE '!'", ['%;' . $escaped . ';%']);
        })->orderBy('id')->get();
    }
}
