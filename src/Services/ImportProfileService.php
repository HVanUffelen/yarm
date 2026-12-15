<?php

namespace Yarm\Yarm\Services;

class ImportProfileService
{
    public function __construct(private ImportProfileRegistry $registry)
    {
    }

    public function profileForSource(string $source): array
    {
        $source = $this->normalizeSource($source);
        foreach ($this->all() as $key => $profile) {
            if ($key === 'general') {
                continue;
            }

            if (in_array(strtoupper($source), $profile['legacy_keys'] ?? [], true)) {
                return ['key' => (string) $key] + $profile;
            }
            $sourceLibrary = $this->normalizeSource((string) ($profile['source_library'] ?? ''));
            $aliases = array_map(fn ($alias) => $this->normalizeSource((string) $alias), (array) ($profile['aliases'] ?? []));

            if ($this->normalizedSourceMatchesProfile($source, (string) $key, $sourceLibrary, $aliases)) {
                return ['key' => (string) $key] + $profile;
            }
        }

        return ['key' => 'general'] + $this->generalProfile();
    }

    public function profileByKey(string $key): array
    {
        $profiles = $this->all();
        foreach ($profiles as $canonical => $candidate) {
            if (in_array(strtoupper($key), $candidate['legacy_keys'] ?? [], true)) {
                return ['key' => $canonical] + $candidate;
            }
        }
        $profile = $profiles[$key] ?? $profiles[strtoupper($key)] ?? $this->generalProfile();

        return ['key' => (string) ($profile['key'] ?? $key)] + $profile;
    }

    public function sourceLibraryForSource(string $source): string
    {
        $profile = $this->profileForSource($source);

        return (string) ($profile['source_library'] ?? $source);
    }

    public function sourcePair(string $key): array
    {
        $profile = $this->profileByKey($key);
        $aliases = (array) ($profile['aliases'] ?? []);

        return [
            (string) ($profile['source_library'] ?? $key),
            (string) ($aliases[0] ?? strtolower($key)),
        ];
    }

    public function shouldImportKeywords(string $source): bool
    {
        return (bool) ($this->profileForSource($source)['keyword_import'] ?? true);
    }

    public function mappedMarcType(array $importData, string $source): ?string
    {
        $map = [];
        foreach ((array) ($this->profileForSource($source)['marc_340_type_map'] ?? []) as $value => $type) {
            $map[mb_strtolower(trim((string) $value))] = trim((string) $type);
        }
        $types = [];
        foreach ((array) ($importData['marc_340_types'] ?? []) as $value) {
            $type = $map[mb_strtolower(trim((string) $value))] ?? '';
            if ($type !== '') {
                $types[$type] = true;
            }
        }
        if (count($types) > 1) {
            throw new \UnexpectedValueException('Conflicting configured record types from MARC 340$a.');
        }
        return array_key_first($types);
    }

    public function shouldSkipDuplicateCheck(string $source): bool
    {
        return (bool) ($this->profileForSource($source)['skip_duplicate_check'] ?? false);
    }

    public function marcClassification(array $importData, string $source): array
    {
        $profile = $this->profileForSource($source);
        $values = array_values(array_unique(array_filter(array_map(
            static fn ($value): string => mb_strtolower(trim((string) $value)),
            (array) ($importData['marc_340_types'] ?? [])
        ), static fn (string $value): bool => $value !== '')));
        $decision = ['type' => $this->mappedMarcType($importData, $source), 'review_required' => false, 'clear_genre' => false, 'note' => null];
        $identifier = trim((string) ($importData['marc_record_identifier'] ?? ''));
        $override = $profile['marc_record_type_overrides'][$identifier] ?? null;
        if (is_array($override) && $values !== [] && !empty($override['expected_340_types'])) {
            $expected = array_map(static fn ($value): string => mb_strtolower(trim((string) $value)), (array) $override['expected_340_types']);
            if (array_diff($values, $expected) === [] && array_diff($expected, $values) === [] && !empty($override['type'])) {
                return ['type' => (string) $override['type'], 'review_required' => false,
                    'clear_genre' => (bool) ($override['clear_genre'] ?? false),
                    'note' => 'Reviewed classification correction for source record ' . $identifier . ': MARC 340$a [' . implode(', ', $values) . '] -> ' . $override['type'] . '. ' . ($override['reason'] ?? '')];
            }
        }
        $review = (array) ($profile['marc_340_review'] ?? []);
        $known = array_map(static fn ($value): string => mb_strtolower(trim((string) $value)), array_keys((array) ($profile['marc_340_type_map'] ?? [])));
        if (($review['unmapped_values'] ?? false) && array_diff($values, $known) !== []) {
            $decision = ['type' => (string) ($review['fallback_type'] ?? 'Miscellaneous'), 'review_required' => true, 'clear_genre' => true,
                'note' => ($review['note_marker'] ?? 'Classification review required') . ': source values [' . implode(', ', $values) . ']; no reliable bibliographic type mapping.'];
        }
        return $decision;
    }

    public function isSource(string $source, string $key): bool
    {
        $profile = $this->profileForSource($source);
        return $profile['key'] === $key || in_array(strtoupper($key), $profile['legacy_keys'] ?? [], true);
    }

    public function sourceMatchesProfile(string $source, array $profile): bool
    {
        $source = $this->normalizeSource($source);
        $key = (string) ($profile['key'] ?? '');
        $sourceLibrary = $this->normalizeSource((string) ($profile['source_library'] ?? ''));
        $aliases = array_map(
            fn ($alias) => $this->normalizeSource((string) $alias),
            (array) ($profile['aliases'] ?? [])
        );

        return in_array(strtoupper($source), $profile['legacy_keys'] ?? [], true)
            || $this->normalizedSourceMatchesProfile($source, $key, $sourceLibrary, $aliases);
    }

    /** @return list<string> */
    public function configuredSourceKeys(): array
    {
        return array_values(array_filter(
            array_map('strval', array_keys(array_filter($this->all(),
                static fn (array $profile): bool => ($profile['enabled_for_import'] ?? true) !== false))),
            static fn (string $key): bool => strtolower($key) !== 'general',
        ));
    }

    /** Import availability is separate from source matching and metadata mappings. */
    public function importDisabledReason(string $source): ?string
    {
        $profile = $this->profileForSource($source);
        return ($profile['enabled_for_import'] ?? true) === false
            ? __($profile['import_disabled_message'] ?? 'Importing from this source is currently disabled.')
            : null;
    }

    public function all(): array
    {
        $defaultProfiles = $this->registry->all();
        $profiles = config('yarm-import.profiles', []);

        if (!is_array($profiles)) {
            return $defaultProfiles;
        }

        foreach ($defaultProfiles as $canonical => $profile) {
            foreach ($profile['legacy_keys'] ?? [] as $legacy) {
                if (isset($profiles[$legacy])) {
                    $profiles[$canonical] = array_replace_recursive($profiles[$legacy], $profiles[$canonical] ?? []);
                    unset($profiles[$legacy]);
                }
                if (($profiles[$canonical]['group'] ?? null) === $legacy) {
                    $profiles[$canonical]['group'] = $canonical;
                }
            }
        }
        return array_replace_recursive($defaultProfiles, $profiles);
    }

    private function generalProfile(): array
    {
        return $this->all()['general'] ?? ['keyword_import' => true];
    }

    private function normalizeSource(string $source): string
    {
        return mb_strtolower(trim($source));
    }

    private function normalizedSourceMatchesProfile(string $source, string $key, string $sourceLibrary, array $aliases): bool
    {
        if ($source === $this->normalizeSource($key)
            || $source === $sourceLibrary
            || ($sourceLibrary !== '' && str_starts_with($source, $sourceLibrary . ' ('))
            || in_array($source, $aliases, true)) {
            return true;
        }

        return $sourceLibrary !== '' && str_contains($source, $sourceLibrary);
    }
}
