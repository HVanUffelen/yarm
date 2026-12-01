<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Contracts\SearchIndex;

class ImportPersistenceService
{
    public const SKIPPED_MISSING_TITLE = 'Skipped missing title';

    private array $synchronizationPending = [];

    public function synchronizationPending(): array
    {
        return array_values(array_unique($this->synchronizationPending));
    }

    private function notifyPersisted(Ref $ref, string $operation): void
    {
        app(ExtensionRegistry::class)->dispatch('import.record-notes', $ref);
        ($this->referenceLifecycle ?? app(ReferenceLifecycle::class))->persisted($ref, $operation, 'import');
        $result = app(ExtensionRegistry::class)->apply('reference.synchronization-result', [], (int) $ref->id);
        if (($result['lod']['state'] ?? null) === 'pending') $this->synchronizationPending[] = (int) $ref->id;
    }

    public function __construct(
        private ImportProfileService $importProfileService,
        private ImportLanguageRepairService $importLanguageRepairService,
        private ImportMetadataExtensionService $importMetadataExtensionService,
        private ?ImportNoteService $importNoteService = null,
        private ?ReferenceLifecycle $referenceLifecycle = null
    ) {
    }

    public function writeDataToDB($importDataArray, Request $request, $start, $totalToImport, callable $importData, callable $lookForIds, ?callable $progress = null): array
    {
        $notImportedIndexes = [];
        $this->synchronizationPending = [];
        $importCounter = 0;
        $alreadyInDb = 0;
        $skippedByFilter = 0;
        $skippedMissingTitle = 0;
        $presentInDB = '';
        $updated = 0;
        $failed = 0;
        $failedRecords = [];
        $onlyRefID = '';
        $source = is_string($request->input('datasource')) ? trim((string) $request->input('datasource')) : '';
        $importDataArray = array_slice($importDataArray, $start, $totalToImport);

        foreach ($importDataArray as $index => $importDataItem) {
            if (app(ExtensionRegistry::class)->apply('import.record-skip', false, $importDataItem, $source) === true) {
                $notImportedIndexes[] = $index;
                $skippedByFilter++;
                $res = '-1';
            } elseif ($this->shouldSkipRecordByProfile($importDataItem, $source)) {
                $res = '-1';
            } elseif ($this->shouldSkipNonTranslation($importDataItem, $source)) {
                array_push($notImportedIndexes, $index);
                $skippedByFilter++;
                $res = 'Skipped non-translation';
            } else {
                $res = $importData($importDataItem, $source);
            }

            if ($res === self::SKIPPED_MISSING_TITLE) {
                array_push($notImportedIndexes, $index);
                $skippedMissingTitle++;
            }

            if ($res == 'Already in DB') {
                foreach (['source_library', 'signature'] as $identifierField) {
                    if (!isset($importDataItem[$identifierField])) {
                        continue;
                    }

                    $identifier = trim((string) $lookForIds((string) $importDataItem[$identifierField]));
                    if ($identifier === '' || $identifier === 'NoNID') {
                        continue;
                    }

                    $presentInDB = $presentInDB !== ''
                        ? $presentInDB . ', ' . $identifier
                        : $identifier;
                }
                array_push($notImportedIndexes, $index);
                $alreadyInDb++;
            }
            if ($res == 'Updated') {
                $updated++;
            }
            $created = (is_int($res) || (is_string($res) && ctype_digit($res))) && (int) $res > 0;
            $knownSkip = in_array($res, ['-1', -1, 'Skipped non-translation', self::SKIPPED_MISSING_TITLE], true);
            $failure = !$created && !$knownSkip && !in_array($res, ['Already in DB', 'Updated'], true);
            if ($created || in_array($res, ['Already in DB', 'Updated'], true)) {
                $importCounter++;
            }
            if ($failure) {
                $failed++;
                $notImportedIndexes[] = $index;
                $failedRecords[] = ['position_in_batch'=>$index + 1,
                    'source_record_id'=>(string) ($importDataItem['marc_record_identifier'] ?? ''),
                    'message'=>__('Record could not be imported. See the application log for details.')];
                Log::warning('Catalogue import record failed.', ['source'=>$source,
                    'position_in_batch'=>$index + 1,
                    'source_record_id'=>$importDataItem['marc_record_identifier'] ?? null,
                    'error'=>is_string($res) ? $res : 'Unexpected import outcome: '.get_debug_type($res)]);
            }

            $onlyRefID = $res;

            if ($progress !== null) {
                $processed = $index + 1;
                $progress([
                    'processed' => $processed,
                    'imported' => max($importCounter - $alreadyInDb - $updated, 0),
                    'updated' => $updated,
                    'skipped' => $alreadyInDb + $skippedByFilter + $skippedMissingTitle,
                    'failed' => $failed,
                    'last_ref_id' => $created ? (int) $res : null,
                    'message' => __('Importing selected records.') . ' ' . $processed . '/' . $totalToImport,
                ]);
            }
        }

        return [
            $notImportedIndexes,
            $alreadyInDb,
            $presentInDB,
            $updated,
            $importCounter,
            (count($importDataArray) == 1 && $importCounter == 1) ? $onlyRefID : '',
            $skippedByFilter,
            $skippedMissingTitle,
            $this->synchronizationPending(),
            $failed,
            $failedRecords,
        ];
    }

    private function shouldSkipRecordByProfile(array $importDataItem, string $source): bool
    {
        $needle = trim((string) data_get(
            $this->importProfileService->profileForSource($source),
            'record_filter.skip_single_field_notes_containing',
            ''
        ));

        return $needle !== ''
            && count($importDataItem) <= 1
            && isset($importDataItem['notes'])
            && str_contains((string) $importDataItem['notes'], $needle);
    }

    private function shouldSkipNonTranslation(array &$importDataItem, string $source): bool
    {
        $config = (array) ($this->importProfileService->profileForSource($source)['translation_filter'] ?? []);
        if (!($config['enabled'] ?? false)) {
            return false;
        }

        $requireMarcTranslationEvidence = (bool) ($config['require_marc_translation_evidence'] ?? false);
        if (!$requireMarcTranslationEvidence || !array_key_exists('marc_is_translation', $importDataItem)) {
            return false;
        }

        if ((bool) $importDataItem['marc_is_translation'] === true) {
            return false;
        }

        if (($config['accept_title_language_markers'] ?? false) && !empty($importDataItem['marc_title_language_markers'])) {
            return false;
        }

        if (($config['accept_title_language_markers_when_titles_differ'] ?? false)
            && $this->hasTitleLanguageMarkerWithDifferentTitle($importDataItem)) {
            return false;
        }

        if (($config['accept_translator_relator'] ?? false) && !empty($importDataItem['marc_has_translator_relator'])) {
            return false;
        }

        if (($config['accept_multiple_language_codes'] ?? false) && (int) ($importDataItem['marc_language_code_count'] ?? 0) > 1) {
            return false;
        }

        if (($config['accept_marc_translation_notes'] ?? false)
            && (!empty($importDataItem['marc_has_translation_note']) || !empty($importDataItem['marc_has_original_title_note']))) {
            return false;
        }

        if (($config['accept_added_entry_language'] ?? false) && !empty($importDataItem['marc_has_added_entry_language'])) {
            return false;
        }

        if (($config['accept_textual_evidence_patterns'] ?? false)
            && $this->hasTextualTranslationEvidence($importDataItem, (array) ($config['textual_evidence_patterns'] ?? []))) {
            return false;
        }

        if ($this->acceptByExtensionTranslationCandidate($importDataItem, $source)) {
            return false;
        }

        return true;
    }

    private function hasTitleLanguageMarkerWithDifferentTitle(array $importDataItem): bool
    {
        if (empty($importDataItem['marc_title_language_markers'])) {
            return false;
        }

        $title = $this->normalizeTitleForTranslationComparison($importDataItem['title'] ?? '');
        $originalTitle = $this->normalizeTitleForTranslationComparison($importDataItem['orig_title'] ?? '');

        return $title !== '' && $originalTitle !== '' && $title !== $originalTitle;
    }

    private function acceptByExtensionTranslationCandidate(array &$importDataItem, string $source): bool
    {
        $candidate = $this->importMetadataExtensionService->evaluateTranslationCandidate($importDataItem, $source);
        if (!($candidate['accepted'] ?? false)) {
            return false;
        }

        if (empty($importDataItem['languageOriginal']) && !empty($candidate['language_source'])) {
            $importDataItem['languageOriginal'] = $candidate['language_source'];
        }

        if (empty($importDataItem['languageTarget']) && !empty($candidate['language_target'])) {
            $importDataItem['languageTarget'] = $candidate['language_target'];
        }

        $importDataItem['translation_candidate_evidence'] = $candidate['evidence'] ?? null;

        return true;
    }

    private function normalizeTitleForTranslationComparison(mixed $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        $value = preg_replace('/<<\s*(.*?)\s*>>/u', '$1', $value) ?? $value;
        $value = preg_replace('/\[\s*(.*?)\s*\]/u', '$1', $value) ?? $value;
        $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? $value;

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? $value));
    }

    private function hasTextualTranslationEvidence(array $importDataItem, array $patterns): bool
    {
        if ($patterns === []) {
            return false;
        }

        $text = $this->flattenImportDataText($importDataItem);
        if ($text === '') {
            return false;
        }

        foreach ($patterns as $pattern) {
            $pattern = (string) $pattern;
            if ($pattern === '') {
                continue;
            }

            if (@preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }

    private function flattenImportDataText(mixed $value): string
    {
        if (is_array($value)) {
            return trim(implode(' ', array_map(fn ($item) => $this->flattenImportDataText($item), $value)));
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return '';
    }

    public function importData(
        $importData,
        $source,
        callable $setRefAndData,
        callable $checkIfDataAlreadyExist,
        callable $savingRef,
        callable $addIdToDlitGroup,
        callable $addIdToImportGroup,
        callable $fillingAssociatedTables
    )
    {
        DB::beginTransaction();

        try {
            $profile = $this->importProfileService->profileForSource((string) $source);

            $translator = $importData['translator'] ?? '';
            $illustrator = $importData['illustrator'] ?? '';

            [$ref, $data] = $setRefAndData($importData, $source);

            if (!$this->hasImportableTitle($ref->title ?? null)) {
                DB::rollBack();
                return self::SKIPPED_MISSING_TITLE;
            }

            $checkIfDataAlreadyExist = !$this->importProfileService->shouldSkipDuplicateCheck($source)
                ? $checkIfDataAlreadyExist($data, $ref, $illustrator, $translator, $importData, $source)
                : 200;

            if (is_array($checkIfDataAlreadyExist) && ($checkIfDataAlreadyExist['status'] ?? null) === 'Updated') {
                DB::commit();
                $updatedRef = Ref::find($checkIfDataAlreadyExist['ref_id'] ?? null);
                if ($updatedRef !== null) {
                    $this->notifyPersisted($updatedRef, 'updated');
                }
                return 'Updated';
            }

            if ($checkIfDataAlreadyExist != 200) {
                DB::rollBack();
                return $checkIfDataAlreadyExist;
            }

            [$success, $ref] = $savingRef($ref);

            if ($success !== true) {
                DB::rollBack();
                return $success;
            }

            $addIdToDlitGroup($ref);

            $groupName = trim((string) ($profile['group'] ?? ''));
            if ($groupName !== '') {
                $addIdToImportGroup($ref, $groupName);
            }

            $fillingAssociatedTables = $fillingAssociatedTables($importData, $ref, $source);
            if ($fillingAssociatedTables != 200) {
                DB::rollBack();
                return $fillingAssociatedTables;
            }

            DB::commit();
            $this->refreshSearchIndex($ref);

            try {
                $this->importLanguageRepairService->repairAfterImport($ref, $source, $importData);
            } catch (\Throwable $e) {
                Log::warning('Post-import language repair failed.', [
                    'ref_id' => $ref->id ?? null,
                    'source' => $source,
                    'error' => $e->getMessage(),
                ]);
                ($this->importNoteService ?? app(ImportNoteService::class))->appendImporterChangeNote($ref, [
                    'Post-import language repair failed: ' . $e->getMessage(),
                ], 'Post-import language repair');
            }

            try {
                $this->importMetadataExtensionService->repairAfterImport($ref, $source);
            } catch (\Throwable $e) {
                Log::warning('Post-import metadata extension repair failed.', [
                    'ref_id' => $ref->id ?? null,
                    'source' => $source,
                    'error' => $e->getMessage(),
                ]);
            }

            $this->appendCleanImportNoteIfNeeded($ref, (string) $source);

            $this->notifyPersisted($ref->fresh(), 'created');

            return $ref->id;
        } catch (\Throwable $e) {
            DB::rollBack();
            return 'Error ( importing ref ): ' . $e->getMessage();
        }
    }

    private function hasImportableTitle(mixed $title): bool
    {
        if (!is_scalar($title)) {
            return false;
        }

        $title = html_entity_decode((string) $title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $title = preg_replace('/[\s\p{Z}]+/u', ' ', $title) ?? $title;

        return trim($title) !== '';
    }

    private function refreshSearchIndex(Ref $ref): void
    {
        $searchIndex = app(SearchIndex::class);
        if (!$searchIndex->available()) {
            return;
        }

        try {
            $searchIndex->indexReference($ref->fresh() ?? $ref);
        } catch (\Throwable $exception) {
            Log::warning('Could not refresh imported ref in the search index.', [
                'ref_id' => $ref->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function appendCleanImportNoteIfNeeded(Ref $ref, string $source): void
    {
        $ref = $ref->fresh() ?? $ref;
        $notes = (string) ($ref->notes ?? '');
        if (str_contains($notes, ImportNoteService::START_MARKER)
            || str_contains($notes, ImportNoteService::LEGACY_AUTO_CHECK_FAILURE_PREFIX)) {
            return;
        }

        $profile = $this->importProfileService->profileForSource($source ?: (string) ($ref->source_library ?? ''));
        $languageRepairConfig = $profile['post_import_language_repair'] ?? [];
        if (is_array($languageRepairConfig)
            && (bool) ($languageRepairConfig['enabled'] ?? false)
            && (!$this->hasLanguage($ref->language_source_id) || !$this->hasLanguage($ref->language_target_id))) {
            $missing = [];
            if (!$this->hasLanguage($ref->language_source_id)) {
                $missing[] = 'original language';
            }
            if (!$this->hasLanguage($ref->language_target_id)) {
                $missing[] = 'target language';
            }

            ($this->importNoteService ?? app(ImportNoteService::class))->appendImporterChangeNote($ref, [
                'Post-import language repair did not set ' . implode(' and ', $missing) . '; manual review is required.',
            ], 'Post-import language repair');

            return;
        }

        ($this->importNoteService ?? app(ImportNoteService::class))->appendImporterChangeNote($ref, [
            'Import completed without errors.',
        ]);
    }

    private function hasLanguage($languageId): bool
    {
        return (int) $languageId > 0;
    }
}
