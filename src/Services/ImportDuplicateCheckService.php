<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Collection;
use Yarm\Yarm\Models\Ref;

class ImportDuplicateCheckService
{
    public function __construct(private ImportProfileService $importProfileService)
    {
    }

    public function checkOnHashAndIds(Ref $ref, ?string $author = null): Collection
    {
        $sourceLibrary = (string) $ref->source_library;
        $sourceLibraryIdMatch = $this->sourceLibraryIdMatch($sourceLibrary);
        $id = (string) ($sourceLibraryIdMatch['id'] ?? 'NoNID');
        $hashes = array_values(array_unique(array_filter(array_merge(
            [(string) $ref->hash],
            $this->firstEditionHashesForEmptyEdition($ref, $author)
        ))));

        $matches = collect();
        if ($this->hasExternalId($id)) {
            $matches = Ref::query()
                ->whereLike('source_library', '%' . $id . '%', caseSensitive: true)
                ->get();

            if ($matches->isNotEmpty() && ($sourceLibraryIdMatch['stop_on_match'] ?? false) === true) {
                return $matches->unique('id')->values();
            }
        }

        if ($hashes !== []) {
            $matches = $matches->merge(
                Ref::query()
                    ->whereIn('hash', $hashes)
                    ->get()
            );
        }

        return $matches
            ->merge($this->checkOnBibliographicFields($ref))
            ->unique('id')
            ->values();
    }

    public function existsOnHashAndIds(Ref $ref, ?string $author = null): bool
    {
        return $this->checkOnHashAndIds($ref, $author)->isNotEmpty();
    }

    private function firstEditionHashesForEmptyEdition(Ref $ref, ?string $author = null): array
    {
        if (config('yarm-import.duplicate_check.empty_edition_matches_first_edition', true) !== true) {
            return [];
        }

        $edition = trim((string) $ref->edition);
        if ($edition !== '') {
            return [];
        }

        $firstEditionRef = clone $ref;
        $firstEditionRef->edition = 1;

        return array_map(
            static fn (?string $hashAuthor) => $firstEditionRef->hash($hashAuthor),
            $this->authorHashVariants($author)
        );
    }

    private function authorHashVariants(?string $author): array
    {
        if ($author === null || trim($author) === '') {
            return [null];
        }

        $variants = [trim($author)];
        $titleCasedFirstLetter = preg_replace_callback(
            '/^\p{Ll}/u',
            static fn (array $match) => mb_strtoupper($match[0]),
            $variants[0]
        );

        if (is_string($titleCasedFirstLetter) && $titleCasedFirstLetter !== '') {
            $variants[] = $titleCasedFirstLetter;
        }

        return array_values(array_unique($variants));
    }

    public function lookForIds(string $sourceLibrary): string
    {
        return (string) ($this->sourceLibraryIdMatch($sourceLibrary)['id'] ?? 'NoNID');
    }

    private function sourceLibraryIdMatch(string $sourceLibrary): array
    {
        foreach ($this->sourceLibraryIdPatternGroups() as $patternGroup) {
            if (!is_array($patternGroup)) {
                continue;
            }

            $contains = (string) ($patternGroup['contains'] ?? '');
            if ($contains !== '' && strpos($sourceLibrary, $contains) === false) {
                continue;
            }

            foreach ((array) ($patternGroup['patterns'] ?? []) as $pattern) {
                if (!is_string($pattern) || $pattern === '') {
                    continue;
                }

                if (@preg_match($pattern, $sourceLibrary, $match) === 1) {
                    return [
                        'id' => trim((string) ($match[1] ?? $match[0] ?? 'NoNID')),
                        'stop_on_match' => ($patternGroup['stop_on_match'] ?? false) === true,
                    ];
                }
            }
        }

        return ['id' => 'NoNID', 'stop_on_match' => false];
    }

    private function checkOnBibliographicFields(Ref $ref): Collection
    {
        $title = trim((string) $ref->title);
        if ($title === '' || $title === 'title not found') {
            return collect();
        }

        $query = Ref::query()->where('title', $title);

        foreach (['container', 'year', 'edition'] as $field) {
            $value = $ref->{$field};
            if ($value === null || $value === '') {
                $query->whereNull($field);
            } else {
                $query->where($field, $value);
            }
        }

        foreach (['language_source_id', 'language_target_id'] as $field) {
            $value = $ref->{$field};
            if ($value !== null && $value !== '') {
                $query->where($field, $value);
            }
        }

        $sourcePrefix = $this->sourceLibraryPrefix((string) $ref->source_library);
        if ($sourcePrefix !== '') {
            $query->whereLike('source_library', $sourcePrefix . '%', caseSensitive: true);
        }

        return $query->get();
    }

    private function hasExternalId(string $id): bool
    {
        return trim($id) !== '' && $id !== 'NoNID';
    }

    private function sourceLibraryPrefix(string $sourceLibrary): string
    {
        $sourceLibrary = trim($sourceLibrary);
        if ($sourceLibrary === '') {
            return '';
        }

        $profileSource = trim((string) ($this->importProfileService->profileForSource($sourceLibrary)['source_library'] ?? ''));
        if ($profileSource !== '') {
            return $profileSource;
        }

        return mb_strlen($sourceLibrary) >= 8 ? $sourceLibrary : '';
    }

    private function sourceLibraryIdPatternGroups(): array
    {
        $patternGroups = config('yarm-import.duplicate_check.source_library_id_patterns', []);
        $patternGroups = is_array($patternGroups) ? $patternGroups : [];

        foreach ($this->importProfileService->all() as $profile) {
            if (!is_array($profile)) {
                continue;
            }

            $profilePatterns = data_get($profile, 'duplicate_check.source_library_id_patterns', []);
            if (is_array($profilePatterns)) {
                $patternGroups = array_merge($patternGroups, $profilePatterns);
            }
        }

        return $patternGroups;
    }
}
