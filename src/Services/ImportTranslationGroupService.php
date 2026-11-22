<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Group_ref;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Ref;

class ImportTranslationGroupService
{
    public function linkConfiguredGroups(Ref $ref, ?string $source = null): void
    {
        $groups = $this->groupNamesForRef($ref, $source);
        if ($groups === []) {
            return;
        }

        foreach ($groups as $groupName) {
            $this->linkGroup($ref, $groupName);
        }
    }

    public function groupNamesForRef(Ref $ref, ?string $source = null): array
    {
        $mapping = $this->translationGroupMapping($source ?: (string) $ref->source_library);
        if ($mapping === []) {
            return [];
        }

        $groups = [];
        if (isset($mapping['*']) && is_string($mapping['*'])) {
            $groups[] = trim($mapping['*']);
        }

        $language = $this->targetLanguageName($ref);
        if ($language !== null && isset($mapping[$language]) && is_string($mapping[$language])) {
            $groups[] = trim($mapping[$language]);
        }

        $countryGroups = [];
        $resolution = empty($mapping['publication_countries']) ? null : app(PlaceCountryResolver::class)->resolvePublication($ref);
        $resolvedCountries = ($resolution['status'] ?? null) === 'resolved' ? $resolution['countries'] : [];
        foreach ((array) ($mapping['publication_countries'] ?? []) as $rule) {
            if (!is_array($rule) || empty($rule['group'])) continue;
            $normalize = static fn ($value) => mb_strtolower(trim((string) $value));
            $countries = array_map($normalize, (array) ($rule['countries'] ?? []));
            if (array_intersect($resolvedCountries, $countries) !== []) {
                $countryGroups[] = trim($rule['group']);
            }
        }
        if ($countryGroups === [] && is_string($mapping['publication_country_fallback'] ?? null)) {
            $countryGroups[] = trim($mapping['publication_country_fallback']);
        }
        $groups = array_merge($groups, $countryGroups);

        return array_values(array_unique(array_filter($groups, static fn (string $group): bool => $group !== '')));
    }

    private function translationGroupMapping(string $source): array
    {
        foreach ($this->configuredSourceMappings() as $sourceConfig) {
            if (!$this->sourceMatches($source, $sourceConfig)) {
                continue;
            }

            $mapping = $sourceConfig['translation_groups'] ?? [];
            return is_array($mapping) ? $mapping : [];
        }

        return [];
    }

    private function configuredSourceMappings(): array
    {
        $configs = [];
        $yarmSources = config('yarm-import.translation_groups.sources', []);
        if (is_array($yarmSources)) {
            foreach ($yarmSources as $source => $mapping) {
                if (!is_array($mapping)) {
                    continue;
                }

                $configs[] = [
                    'label' => is_string($source) ? $source : '',
                    'aliases' => is_array($mapping['aliases'] ?? null) ? $mapping['aliases'] : [],
                    'translation_groups' => is_array($mapping['translation_groups'] ?? null) ? $mapping['translation_groups'] : $mapping,
                ];
            }
        }

        return app(ExtensionRegistry::class)->apply('import.translation-group-sources', $configs);
    }

    private function sourceMatches(string $source, array $sourceConfig): bool
    {
        $source = trim($source);
        if ($source === '') {
            return false;
        }

        $candidates = array_filter(array_map('trim', array_merge(
            [(string) ($sourceConfig['label'] ?? '')],
            array_map('strval', (array) ($sourceConfig['aliases'] ?? []))
        )));

        foreach ($candidates as $candidate) {
            if ($candidate !== '' && str_contains($source, $candidate)) {
                return true;
            }
        }

        return false;
    }

    private function targetLanguageName(Ref $ref): ?string
    {
        $languageId = (int) ($ref->language_target_id ?? 0);
        if ($languageId <= 0) {
            return null;
        }

        $language = Language::find($languageId);

        return $language?->name;
    }

    private function linkGroup(Ref $ref, string $groupName): void
    {
        $group = Group::where('name', $groupName)->first();
        if ($group === null) {
            return;
        }

        $alreadyStored = Group_ref::where('group_id', $group->id)
            ->where('ref_id', $ref->id)
            ->exists();
        if ($alreadyStored) {
            return;
        }

        $refGroup = new Group_ref();
        $refGroup->group_id = $group->id;
        $refGroup->ref_id = $ref->id;
        $refGroup->timestamps = true;
        $refGroup->save();
    }
}
