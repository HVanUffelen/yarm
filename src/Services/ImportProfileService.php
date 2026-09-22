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
        foreach ($this->profiles() as $key => $profile) {
            if ($key === 'general') {
                continue;
            }

            $sourceLibrary = $this->normalizeSource((string) ($profile['source_library'] ?? ''));
            $aliases = array_map(fn ($alias) => $this->normalizeSource((string) $alias), (array) ($profile['aliases'] ?? []));

            if ($source === $this->normalizeSource((string) $key)
                || $source === $sourceLibrary
                || ($sourceLibrary !== '' && str_starts_with($source, $sourceLibrary . ' ('))
                || in_array($source, $aliases, true)) {
                return ['key' => (string) $key] + $profile;
            }
        }

        return ['key' => 'general'] + $this->generalProfile();
    }

    public function profileByKey(string $key): array
    {
        $profiles = $this->profiles();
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

    /** @return list<string> */
    public function configuredSourceKeys(): array
    {
        return array_values(array_filter(
            array_map('strval', array_keys($this->profiles())),
            static fn (string $key): bool => strtolower($key) !== 'general',
        ));
    }

    private function profiles(): array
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
        return $this->profiles()['general'] ?? ['keyword_import' => true];
    }

    private function normalizeSource(string $source): string
    {
        return mb_strtolower(trim($source));
    }
}
