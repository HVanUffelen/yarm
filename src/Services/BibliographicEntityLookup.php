<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Keyword;

/** Read-only candidate lookups shared with administrative transfers. */
class BibliographicEntityLookup
{
    /** Resolve imported people locally; never choose the first ambiguous identity. */
    public function importedPerson(string $surname, ?string $firstName, array $identifiers = [], string $source = '', string $record = '', ?string &$reviewEvidence = null): ?Name
    {
        $identifiers = array_filter($identifiers, static fn ($value) => trim((string) $value) !== '');
        $reviewEvidence = null;
        $conflicts = static fn (Name $person) => array_any(array_keys($identifiers),
            static fn ($field) => trim((string) $person->{$field}) !== ''
                && trim((string) $person->{$field}) !== trim((string) $identifiers[$field]));
        if ($identifiers !== []) {
            $matches = Name::query()->where(function ($query) use ($identifiers) {
                foreach ($identifiers as $field=>$value) $query->orWhere($field, $value);
            })->get();
            if ($matches->count() > 1 || ($matches->count() === 1 && $conflicts($matches->first()))) {
                $review = app(ImportEditorialReview::class)->person($matches, $surname, $firstName, $identifiers, $source, $record);
                if ($review && !$conflicts($review['person'])) {
                    $reviewEvidence = $review['evidence'];
                    return $review['person'];
                }
                throw new \UnexpectedValueException('Conflicting or duplicate local person authority identifiers; editorial review required. Local person IDs: '
                    .$matches->pluck('id')->sort()->implode(', ').'.');
            }
            if ($matches->count() === 1) return $matches->first();
        }
        $matches = Name::query()->where('name',$surname)->where('first_name',$firstName)->get()->reject($conflicts)->values();
        if ($matches->count() > 1) {
            $review = app(ImportEditorialReview::class)->person($matches, $surname, $firstName, $identifiers, $source, $record);
            if ($review) {
                $reviewEvidence = $review['evidence'];
                return $review['person'];
            }
            throw new \UnexpectedValueException('Ambiguous local person name; editorial review required.');
        }
        return $matches->first();
    }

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
