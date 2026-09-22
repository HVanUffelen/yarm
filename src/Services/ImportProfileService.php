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

    public function shouldSkipDuplicateCheck(string $source): bool
    {
        return (bool) ($this->profileForSource($source)['skip_duplicate_check'] ?? false);
    }

    public function isSource(string $source, string $key): bool
    {
        return $this->profileForSource($source)['key'] === $key;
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

        return $this->normalizedSourceMatchesProfile($source, $key, $sourceLibrary, $aliases);
    }

    /** @return list<string> */
    public function configuredSourceKeys(): array
    {
        return array_values(array_filter(
            array_map('strval', array_keys($this->all())),
            static fn (string $key): bool => strtolower($key) !== 'general',
        ));
    }

    public function all(): array
    {
        $defaultProfiles = $this->registry->all();
        $profiles = config('yarm-import.profiles', []);

        if (!is_array($profiles)) {
            return $defaultProfiles;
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
