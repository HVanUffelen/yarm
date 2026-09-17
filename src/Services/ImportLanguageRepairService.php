<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\Language\TitleLanguageReviewService;
use Yarm\Yarm\Support\ElasticsearchSupport;

class ImportLanguageRepairService
{
    public function __construct(
        private ImportProfileService $importProfileService,
        private TitleLanguageReviewService $titleLanguageReviewService,
        private ImportNoteService $importNoteService
    ) {
    }

    public function repairAfterImport(Ref $ref, string $source, array $importData = []): bool
    {
        $profile = $this->importProfileService->profileForSource($source ?: (string) ($ref->source_library ?? ''));
        $config = $profile['post_import_language_repair'] ?? [];
        if (!is_array($config) || !(bool) ($config['enabled'] ?? false)) {
            return false;
        }

        $methods = (array) ($config['methods'] ?? ['title']);
        $changed = false;

        if (in_array('source_from_original_title', $methods, true)) {
            $changed = $this->repairSourceFromOriginalTitle($ref, $config, $importData) || $changed;
        }

        if (in_array('target_from_title', $methods, true)) {
            $changed = $this->repairTargetFromTitle($ref, $config, $importData) || $changed;
        }

        if (in_array('title', $methods, true)) {
            $changed = $this->repairFromTitle($ref, $config, $importData) || $changed;
        }

        return $changed;
    }

    private function repairSourceFromOriginalTitle(Ref $ref, array $config, array $importData): bool
    {
        $ref = $ref->fresh() ?? $ref;
        $onlyMissing = (bool) ($config['only_missing'] ?? true);
        $replaceSameSourceAndTarget = (bool) ($config['replace_source_when_same_as_target'] ?? false)
            && $this->hasLanguage($ref->language_source_id)
            && $this->hasLanguage($ref->language_target_id)
            && (int) $ref->language_source_id === (int) $ref->language_target_id;

        if ($onlyMissing && $this->hasLanguage($ref->language_source_id) && !$replaceSameSourceAndTarget) {
            return $this->promoteAfterNoLanguageChange($ref, $config);
        }

        if (!(bool) ($config['apply_original_title_detection'] ?? false)) {
            return false;
        }

        if (!ElasticsearchSupport::isAvailable()) {
            return false;
        }

        $originalTitle = trim((string) ($ref->orig_title ?? $importData['orig_title'] ?? ''));
        if ($originalTitle === '') {
            return false;
        }

        $evaluation = $this->titleLanguageReviewService->evaluateTitle(
            $originalTitle,
            max(1, (int) ($config['original_title_min_length'] ?? $config['min_length'] ?? 12)),
            max(0.0, min(1.0, (float) ($config['original_title_min_probability'] ?? $config['min_probability'] ?? 0.95))),
            max(0.0, min(1.0, (float) ($config['original_title_min_gap'] ?? $config['min_gap'] ?? 0.20)))
        );

        if (($evaluation['status'] ?? '') !== 'safe_candidate') {
            return false;
        }

        $languageCode = strtolower((string) ($evaluation['language_code'] ?? ''));
        $allowedCodes = array_values(array_filter(array_map(
            static fn ($code): string => strtolower(trim((string) $code)),
            (array) ($config['apply_safe_codes'] ?? [])
        )));
        if ($allowedCodes !== [] && !in_array($languageCode, $allowedCodes, true)) {
            return false;
        }

        $languageId = $evaluation['language_id'] ?? null;
        if (!is_int($languageId)) {
            return false;
        }

        Ref::query()->where('id', $ref->id)->update([
            'language_source_id' => $languageId,
            'updated_at' => now(),
        ]);
        $previousLanguage = $replaceSameSourceAndTarget
            ? ' replacing ' . $this->languageName((int) $ref->language_source_id)
            : '';
        $this->importNoteService->appendImporterChangeNote($ref, [
            'Original language set to ' . $this->languageName($languageId) . $previousLanguage . ' from original title language detection.',
        ], 'Post-import language repair');

        $changed = true;
        if ($this->promoteIfLanguageComplete($ref, $config)) {
            $changed = true;
        }

        if ($changed) {
            $this->refreshElasticsearch($ref);
        }

        return $changed;
    }

    private function repairTargetFromTitle(Ref $ref, array $config, array $importData): bool
    {
        $ref = $ref->fresh() ?? $ref;
        $onlyMissing = (bool) ($config['only_missing'] ?? true);
        if ($onlyMissing && $this->hasLanguage($ref->language_target_id)) {
            return $this->promoteAfterNoLanguageChange($ref, $config);
        }

        if (!(bool) ($config['apply_target_title_detection'] ?? false)) {
            return false;
        }

        if (!ElasticsearchSupport::isAvailable()) {
            return false;
        }

        $title = $this->targetTitleDetectionText($ref, $config, $importData);
        if ($title === '') {
            return false;
        }

        $evaluation = $this->titleLanguageReviewService->evaluateTitle(
            $title,
            max(1, (int) ($config['target_title_min_length'] ?? $config['min_length'] ?? 12)),
            max(0.0, min(1.0, (float) ($config['target_title_min_probability'] ?? $config['min_probability'] ?? 0.95))),
            max(0.0, min(1.0, (float) ($config['target_title_min_gap'] ?? $config['min_gap'] ?? 0.20)))
        );

        if (($evaluation['status'] ?? '') !== 'safe_candidate') {
            return false;
        }

        $languageCode = strtolower((string) ($evaluation['language_code'] ?? ''));
        $allowedCodes = array_values(array_filter(array_map(
            static fn ($code): string => strtolower(trim((string) $code)),
            (array) ($config['target_title_apply_safe_codes'] ?? $config['apply_safe_codes'] ?? [])
        )));
        if ($allowedCodes !== [] && !in_array($languageCode, $allowedCodes, true)) {
            return false;
        }

        $languageId = $evaluation['language_id'] ?? null;
        if (!is_int($languageId)) {
            return false;
        }

        Ref::query()->where('id', $ref->id)->update([
            'language_target_id' => $languageId,
            'updated_at' => now(),
        ]);
        $this->importNoteService->appendImporterChangeNote($ref, [
            'Target language set to ' . $this->languageName($languageId) . ' from title language detection.',
        ], 'Post-import language repair');

        $changed = true;
        if ($this->promoteIfLanguageComplete($ref, $config)) {
            $changed = true;
        }

        if ($changed) {
            $this->refreshElasticsearch($ref);
        }

        return $changed;
    }

    private function targetTitleDetectionText(Ref $ref, array $config, array $importData): string
    {
        $parts = [
            (string) ($importData['title'] ?? $ref->title ?? ''),
            (string) ($importData['subtitle'] ?? $ref->subtitle ?? ''),
        ];

        if ((bool) ($config['target_title_include_notes'] ?? false)) {
            $parts[] = (string) ($importData['notes'] ?? $ref->notes ?? '');
        }

        $text = implode(' ', array_filter(array_map('trim', $parts)));
        $text = strip_tags($text);
        $text = preg_replace('/[*_`#>\-]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private function repairFromTitle(Ref $ref, array $config, array $importData): bool
    {
        $ref = $ref->fresh() ?? $ref;
        $onlyMissing = (bool) ($config['only_missing'] ?? true);
        $changed = false;

        if ($onlyMissing && $this->hasLanguage($ref->language_source_id) && $this->hasLanguage($ref->language_target_id)) {
            $promoted = $this->promoteIfLanguageComplete($ref, $config);
            if ($promoted) {
                $this->refreshElasticsearch($ref);
            }

            return $promoted;
        }

        if (!(bool) ($config['apply_title_detection'] ?? false)) {
            return false;
        }

        $title = trim((string) (($importData['title'] ?? $ref->title ?? '') . ' ' . ($importData['subtitle'] ?? $ref->subtitle ?? '')));
        if ($title === '') {
            return false;
        }

        $evaluation = $this->titleLanguageReviewService->evaluateTitle(
            $title,
            max(1, (int) ($config['min_length'] ?? 12)),
            max(0.0, min(1.0, (float) ($config['min_probability'] ?? 0.95))),
            max(0.0, min(1.0, (float) ($config['min_gap'] ?? 0.20)))
        );

        if (($evaluation['status'] ?? '') !== 'safe_candidate') {
            return false;
        }

        $languageCode = strtolower((string) ($evaluation['language_code'] ?? ''));
        $allowedCodes = array_values(array_filter(array_map(
            static fn ($code): string => strtolower(trim((string) $code)),
            (array) ($config['apply_safe_codes'] ?? [])
        )));
        if ($allowedCodes !== [] && !in_array($languageCode, $allowedCodes, true)) {
            return false;
        }

        $languageId = $evaluation['language_id'] ?? null;
        if (!is_int($languageId)) {
            return false;
        }

        $updates = [];
        if (!$onlyMissing || !$this->hasLanguage($ref->language_source_id)) {
            $updates['language_source_id'] = $languageId;
        }
        if (!$onlyMissing || !$this->hasLanguage($ref->language_target_id)) {
            $updates['language_target_id'] = $languageId;
        }

        if ($updates === []) {
            return false;
        }

        $updates['updated_at'] = now();
        Ref::query()->where('id', $ref->id)->update($updates);
        $noteChanges = [];
        if (array_key_exists('language_source_id', $updates)) {
            $noteChanges[] = 'Original language set to ' . $this->languageName($languageId) . ' from title language detection.';
        }
        if (array_key_exists('language_target_id', $updates)) {
            $noteChanges[] = 'Target language set to ' . $this->languageName($languageId) . ' from title language detection.';
        }
        $this->importNoteService->appendImporterChangeNote($ref, $noteChanges, 'Post-import language repair');
        $changed = true;

        if ($this->promoteIfLanguageComplete($ref, $config)) {
            $changed = true;
        }

        if ($changed) {
            $this->refreshElasticsearch($ref);
        }

        return $changed;
    }

    private function hasLanguage($languageId): bool
    {
        return (int) $languageId > 0;
    }

    private function languageName(int $languageId): string
    {
        return (string) (DB::table('languages')->where('id', $languageId)->value('name') ?? ('language #' . $languageId));
    }

    private function promoteAfterNoLanguageChange(Ref $ref, array $config): bool
    {
        $promoted = $this->promoteIfLanguageComplete($ref, $config);
        if ($promoted) {
            $this->refreshElasticsearch($ref);
        }

        return $promoted;
    }

    private function promoteIfLanguageComplete(Ref $ref, array $config): bool
    {
        $statusId = (int) ($config['status_when_language_complete_id'] ?? 0);
        if ($statusId <= 0) {
            return false;
        }

        $ref = $ref->fresh() ?? $ref;
        if (!$this->hasLanguage($ref->language_source_id) || !$this->hasLanguage($ref->language_target_id)) {
            return false;
        }

        $statusName = (string) ($config['status_when_language_complete_name'] ?? 'Auto-checked');
        $this->ensureStatusExists($statusId, $statusName);

        if ((int) ($ref->status_id ?? 0) === $statusId) {
            return false;
        }

        Ref::query()->where('id', $ref->id)->update([
            'status_id' => $statusId,
            'updated_at' => now(),
        ]);
        $this->importNoteService->appendImporterChangeNote($ref, [
            'Status set to ' . $statusName . ' because original and target languages are present.',
        ], 'Post-import language repair');

        return true;
    }

    private function ensureStatusExists(int $statusId, string $name): void
    {
        if (DB::table('statuses')->where('id', $statusId)->exists()) {
            DB::table('statuses')
                ->where('id', $statusId)
                ->update([
                    'name' => $name,
                    'enabled' => 'true',
                    'updated_at' => now(),
                ]);

            return;
        }

        DB::table('statuses')->insert([
            'id' => $statusId,
            'name' => $name,
            'enabled' => 'true',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function refreshElasticsearch(Ref $ref): void
    {
        $workflow = ElasticsearchSupport::workflow();
        if ($workflow === null || !method_exists($workflow, 'updateOrStoreRefDocument')) {
            return;
        }

        try {
            $workflow->updateOrStoreRefDocument($ref->fresh() ?? $ref);
        } catch (\Throwable $exception) {
            Log::warning('Could not refresh imported ref language repair in Elasticsearch.', [
                'ref_id' => $ref->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
