<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Ref;

class ImportMetadataExtensionService
{
    public function __construct(
        private ImportProfileService $profiles,
        private ExtensionRegistry $extensions
    ) {
    }

    public function repairAfterImport(Ref $ref, string $source): bool
    {
        $profile = $this->profiles->profileForSource($source ?: (string) ($ref->source_library ?? ''));
        $config = $profile['metadata_repair'] ?? [];
        $config = $this->extensions->apply('import.metadata-repair-config', $config, $ref, $source);
        if (!is_array($config) || !(bool) ($config['enabled'] ?? false)) {
            return false;
        }

        return (bool) ($this->extensions->first('import.metadata-repair', $ref, $config, $source) ?? false);
    }

    public function evaluateTranslationCandidate(array $importData, string $source): array
    {
        $review = app(ImportEditorialReview::class)->translation($importData, $source);
        if ($review !== null) return $review;
        $profile = $this->profiles->profileForSource($source);
        $config = $profile['translation_candidate'] ?? [];
        if (!is_array($config) || !(bool) ($config['enabled'] ?? false)) {
            return ['accepted' => false, 'confidence' => 0.0];
        }

        $result = $this->extensions->first('import.translation-candidate', $importData, $config, $source);

        return is_array($result) ? $result : ['accepted' => false, 'confidence' => 0.0];
    }
}
