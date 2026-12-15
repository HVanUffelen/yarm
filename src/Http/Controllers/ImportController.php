<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Yarm\Yarm\Jobs\ProcessYarmImportRunJob;
use Yarm\Yarm\Services\ImportConversionService;
use Yarm\Yarm\Services\ImportDuplicateCheckService;
use Yarm\Yarm\Services\ImportPersistenceService;
use Yarm\Yarm\Models\ImportRun;
use Yarm\Yarm\Services\ImportProfileService;
use Yarm\Yarm\Services\ImportRunService;
use Yarm\Yarm\Services\ImportRefPreparationService;
use Yarm\Yarm\Services\ImportTranslationGroupService;
use Yarm\Yarm\Services\ImportWorkflowService;
use Yarm\Yarm\Services\NameAuthorityEnrichmentService;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Group_ref;
use Yarm\Yarm\Models\Identifier;
use Yarm\Yarm\Models\Identifier_type;
use Yarm\Yarm\Models\Keyword;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Name_ref;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Place_ref;
use Yarm\Yarm\Models\PlaceRefs2GeoPlaces;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Contracts\SearchIndex;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Services\ReferenceDataResolver;
use Yarm\Yarm\Services\PlaceSelectionResolver;

class ImportController extends Controller
{
    private ImportConversionService $importConversionService;
    private ImportDuplicateCheckService $importDuplicateCheckService;
    private ImportPersistenceService $importPersistenceService;
    private ImportProfileService $importProfileService;
    private ImportRefPreparationService $importRefPreparationService;
    private ImportRunService $importRunService;
    private ImportWorkflowService $importWorkflowService;

    /**
     * ImportController constructor.
     */
    public function __construct(
        ImportWorkflowService $importWorkflowService,
        ImportConversionService $importConversionService,
        ImportDuplicateCheckService $importDuplicateCheckService,
        ImportPersistenceService $importPersistenceService,
        ImportProfileService $importProfileService,
        ImportRunService $importRunService,
        ImportRefPreparationService $importRefPreparationService
    )
    {
        $this->importWorkflowService = $importWorkflowService;
        $this->importConversionService = $importConversionService;
        $this->importDuplicateCheckService = $importDuplicateCheckService;
        $this->importPersistenceService = $importPersistenceService;
        $this->importProfileService = $importProfileService;
        $this->importRunService = $importRunService;
        $this->importRefPreparationService = $importRefPreparationService;
        //only use middleware('auth') if user can login (not on Website) -- ToDo check URL?
        //$this->middleware('auth');
        $this->middleware('can:import-ref');
    }
    //Todo lang
    //Todo errormanagment
    //ToDo export language_target and language_original separate!! to Mods

    /**
     * @param Request $request
     */
    public function import(Request $request)
    {
        $extensionResponse = app(ExtensionRegistry::class)->first('import.request', $request);
        if ($extensionResponse !== null) {
            return $extensionResponse;
        }

        $datasource = $this->datasourceFromRequest($request);

        if (($reason = $this->importProfileService->importDisabledReason($datasource)) !== null) {
            return back()->withInput()->with('alert-danger', $reason);
        }

        if ($request->boolean('run_in_background') && $this->importRunService->backgroundImportsAvailable()) {
            $sourceText = $this->sourceTextFromRequest($request);
            if ($sourceText === null || trim($sourceText) === '') {
                return back()->with('alert-danger', __('No Data to import!'));
            }

            if ((count($request->files) > 0) && ($request->records != null)) {
                return back()->with('alert-danger', __("Pay attention! Import records either by ' pasting the records ' or by ' adding the file '"));
            }

            $importRun = $this->importRunService->create('yarm', [
                'datasource' => $datasource,
                'only' => (string) $request->input('only', ''),
                'input' => $sourceText,
                'payload' => [
                    'datasource' => $datasource,
                    'only' => (string) $request->input('only', ''),
                ],
            ]);

            ProcessYarmImportRunJob::dispatch((int) $importRun->id);

            return redirect()->route('importRunsShow', ['id' => $importRun->id])
                ->with('alert-success', __('Import started in the background.'));
        }

        return $this->importWorkflowService->handle(
            $request,
            fn($sourceText, $sourceFormat) => $this->importConversionService->dformats2Mods($sourceText, $sourceFormat),
            fn($sourceText) => $this->importConversionService->marc2Mods($sourceText, $datasource),
            fn($sourceText, $sourceFormat, $originalSourceText = null) => $this->importConversionService->mods2Yarm($sourceText, $sourceFormat, $originalSourceText),
            fn($importDataArray, $request, $start, $totalToImport, $progress = null) => $this->importPersistenceService->writeDataToDB(
                $importDataArray,
                $request,
                $start,
                $totalToImport,
                fn($importData, $source) => $this->importPersistenceService->importData(
                    $importData,
                    $source,
                    fn($importData, $source) => $this->importRefPreparationService->setRefAndData($importData, $source),
                    fn($data, $ref, $illustrator, $translator, $importData, $source) => $this->checkIfDataAlreadyExist($data, $ref, $illustrator, $translator, $importData, $source),
                    fn($ref) => $this->savingRef($ref),
                    fn($ref) => app(\Yarm\Yarm\Services\ImportTranslationGroupService::class)->linkConfiguredGroups($ref),
                    fn($ref, $groupName) => $this->addIdToImportGroup($ref, $groupName),
                    fn($importData, $ref, $source) => $this->fillingAssociatedTables($importData, $ref, $source)
                ),
                fn($sourceLibrary) => $this->lookForIDS($sourceLibrary),
                $progress
            ),
            fn($refId) => $this->goingToEdit($refId)
        );
    }

    private function datasourceFromRequest(Request $request): string
    {
        $source = is_string($request->input('datasource')) ? trim((string) $request->input('datasource')) : '';
        $profile = $this->importProfileService->profileForSource($source);
        return in_array(strtoupper($source), $profile['legacy_keys'] ?? [], true) ? $profile['key'] : $source;
    }

    public function runQueuedImport(ImportRun $importRun): void
    {
        $loggedInForJob = false;

        if ($importRun->user_id !== null) {
            Auth::loginUsingId((int) $importRun->user_id);
            $loggedInForJob = true;
        }

        try {
            $payload = is_array($importRun->payload) ? $importRun->payload : [];
            $request = Request::create('/import-data', 'POST', [
                'records' => (string) $importRun->input,
                'datasource' => (string) ($payload['datasource'] ?? $importRun->datasource),
                'only' => (string) ($payload['only'] ?? $importRun->only),
            ]);

            $importRun->forceFill([
                'status' => 'running',
                'started_at' => now(),
                'finished_at' => null,
                'message' => null,
                'error' => null,
            ])->save();

            $result = $this->importWorkflowService->process(
                $request,
                fn($sourceText, $sourceFormat) => $this->importConversionService->dformats2Mods($sourceText, $sourceFormat),
                fn($sourceText) => $this->importConversionService->marc2Mods(
                    $sourceText,
                    (string) ($payload['datasource'] ?? $importRun->datasource)
                ),
                fn($sourceText, $sourceFormat, $originalSourceText = null) => $this->importConversionService->mods2Yarm($sourceText, $sourceFormat, $originalSourceText),
                fn($importDataArray, $request, $start, $totalToImport, $progress = null) => $this->importPersistenceService->writeDataToDB(
                    $importDataArray,
                    $request,
                    $start,
                    $totalToImport,
                    fn($importData, $source) => $this->importPersistenceService->importData(
                        $importData,
                        $source,
                        fn($importData, $source) => $this->importRefPreparationService->setRefAndData($importData, $source),
                        fn($data, $ref, $illustrator, $translator, $importData, $source) => $this->checkIfDataAlreadyExist($data, $ref, $illustrator, $translator, $importData, $source),
                        fn($ref) => $this->savingRef($ref),
                    fn($ref) => app(\Yarm\Yarm\Services\ImportTranslationGroupService::class)->linkConfiguredGroups($ref),
                        fn($ref, $groupName) => $this->addIdToImportGroup($ref, $groupName),
                        fn($importData, $ref, $source) => $this->fillingAssociatedTables($importData, $ref, $source)
                    ),
                    fn($sourceLibrary) => $this->lookForIDS($sourceLibrary),
                    $progress
                ),
                fn(array $attributes) => $this->updateQueuedImportProgress($importRun, $attributes)
            );

            $importRun->forceFill([
                'status' => $result['success'] ? 'completed' : 'failed',
                'source_format' => $result['source_format'] ?? null,
                'total' => (int) ($result['total'] ?? 0),
                'processed' => (int) ($result['processed'] ?? 0),
                'imported' => (int) ($result['imported'] ?? 0),
                'updated' => (int) ($result['updated'] ?? 0),
                'skipped' => (int) ($result['skipped'] ?? 0),
                'failed' => (int) ($result['failed'] ?? 0),
                'failed_records' => $result['failed_records'] ?? null,
                'last_ref_id' => is_numeric($result['ref_id'] ?? null) && (int) $result['ref_id'] > 0 ? (int) $result['ref_id'] : null,
                'skipped_records' => trim((string) ($result['skipped_records'] ?? '')) !== '' ? (string) $result['skipped_records'] : null,
                'skipped_records_format' => $result['source_format'] ?? null,
                'message' => $result['success'] ? (string) $result['message'] : null,
                'error' => $result['success'] ? null : (string) $result['message'],
                'finished_at' => now(),
            ])->save();
        } catch (Throwable $exception) {
            $importRun->forceFill([
                'status' => 'failed',
                'error' => $exception->getMessage(),
                'finished_at' => now(),
            ])->save();
        } finally {
            if ($loggedInForJob) {
                Auth::logout();
            }
        }
    }

    /** Reuse profile conversion and persistence, but select only the receipt's record. */
    public function importBulkMarcRecord(string $xml, string $source, string $sourceId): array
    {
        $items = $this->importConversionService->mods2Yarm(
            $this->importConversionService->marc2Mods($xml, $source), 'MARC', $xml
        );
        $selected = array_values(array_filter($items, static fn ($item) => is_array($item)
            && (string) ($item['marc_record_identifier'] ?? '') === $sourceId));
        if (count($selected) !== 1) throw new \RuntimeException('Bulk target identity is missing or ambiguous after conversion.');
        $outcome = null;
        $result = $this->importPersistenceService->writeDataToDB(
            $selected, new Request(['datasource'=>$source]), 0, 1,
            function ($data, $source) use (&$outcome) {
                return $outcome = $this->importPersistenceService->importData(
                    $data, $source,
                    fn ($data, $source) => $this->importRefPreparationService->setRefAndData($data, $source),
                    fn ($data, $ref, $illustrator, $translator, $importData, $source) => $this->checkIfDataAlreadyExist($data, $ref, $illustrator, $translator, $importData, $source),
                    fn ($ref) => $this->savingRef($ref),
                    fn ($ref) => app(\Yarm\Yarm\Services\ImportTranslationGroupService::class)->linkConfiguredGroups($ref),
                    fn ($ref, $group) => $this->addIdToImportGroup($ref, $group),
                    fn ($data, $ref, $source) => $this->fillingAssociatedTables($data, $ref, $source)
                );
            },
            fn ($sourceLibrary) => $this->lookForIDS($sourceLibrary)
        );
        if ((int) $result[9] > 0) return ['status'=>'failed','message'=>(string) $outcome];
        if ($outcome === 'Updated') return ['status'=>'updated','message'=>'Existing record updated.'];
        if ($outcome === 'Already in DB') return ['status'=>'existing','message'=>'Record already in DB.'];
        if (is_numeric($outcome) && (int) $outcome > 0) return ['status'=>'imported','ref_id'=>(int) $outcome,'message'=>'Imported.'];
        return ['status'=>'skipped','message'=>(int) $result[6] > 0 ? 'Skipped by import profile (including translation or set/volume policy).' : 'Skipped: missing title or profile exclusion.'];
    }

    private function updateQueuedImportProgress(ImportRun $importRun, array $attributes): void
    {
        $allowed = [
            'source_format',
            'total',
            'processed',
            'imported',
            'updated',
            'skipped',
            'failed',
            'last_ref_id',
            'message',
        ];

        $updates = array_intersect_key($attributes, array_flip($allowed));
        if ($updates !== []) {
            $importRun->forceFill($updates)->save();
            $importRun->refresh();
        }
    }

    private function sourceTextFromRequest(Request $request): ?string
    {
        $sourceText = app(\Yarm\Yarm\Services\ImportSourceReader::class)->read($request);

        return $sourceText !== null ? $this->normalizeImportTextToUtf8($sourceText) : null;
    }

    private function normalizeImportTextToUtf8(string $text): string
    {
        if ($text === '') {
            return $text;
        }

        if (mb_check_encoding($text, 'UTF-8')) {
            return iconv('UTF-8', 'UTF-8//IGNORE', $text);
        }

        $detectedEncoding = mb_detect_encoding(
            $text,
            ['Windows-1252', 'ISO-8859-1', 'ISO-8859-15', 'UTF-8'],
            true
        );

        $normalized = mb_convert_encoding($text, 'UTF-8', $detectedEncoding ?: 'Windows-1252');

        return iconv('UTF-8', 'UTF-8//IGNORE', $normalized);
    }

    private function buildReturnMessage($totalToImport, $importCounter, $updated, $alreadyInDb, $presentInDB)
    {
        $importCounter = $importCounter - $alreadyInDb;
        return '- ' . __('Total') . ' ' . __('datasets') . ': ' . $totalToImport . ' <br>- '
            . ($importCounter == 0 ? __("no") : $importCounter) . ' ' . __('Dataset' . ($importCounter > 1 ? "s" : "")) . ' ' . __('imported') . '  <br>- '
            . ($updated == 0 ? __("no") : $updated) . ' ' . __('Dataset' . ($updated > 1 ? "s" : "")) . ' ' . __("updated") . '  <br>- '
            . ($alreadyInDb == 0 ? __("no") : $alreadyInDb) . ' ' . __("Dataset" . ($alreadyInDb > 1 ? "s" : ""))
            . ' ' . __('already in DB') . ' ' . ($presentInDB == '' ? "" : "</br> " . (substr_count($presentInDB, ',') + 1) . " " . __('dataset'
                    . ((substr_count($presentInDB, ',') + 1) > 1 ? "s " : " ")) . __('present') . " (ID('s) : " . $presentInDB . " )");
    }

    private function settingBasicParams($request)
    {
        //import formats
        $formatConfig = (array) config('yarm-import.formats', []);
        $import_formats = (array) ($formatConfig['accepted'] ?? []);
        $RIS_ISI_EN_BT = (array) ($formatConfig['convert_to_mods'] ?? []);

        //set max input
        $maxImport = (auth()->user() && auth()->user()->can('admin')) ? 10000 : config('yarm.maximum_import');

        //set source text
        $sourceText = app(\Yarm\Yarm\Services\ImportSourceReader::class)->read($request);

        //set source format
        $sourceFormat = ($sourceText != null) ? $this->identifySourceFormat($sourceText) : null;

        //setting the params
        list($recordsCount, $totalToImport, $start) = ($sourceText != null && $sourceFormat != null) ?
            ($this->settingExtraParams($request, $sourceFormat, $sourceText, $maxImport)) : [0, 1, 0];

        return [$import_formats, $RIS_ISI_EN_BT, $maxImport, $sourceText, $sourceFormat, [$recordsCount, $totalToImport, $start]];
    }

    private function buildNotImported($notImportedIndexes, $originalSourceText, $sourceFormat, $start, $totalToImport)
    {
        $originalSourceTextArray = $this->originalSourceTextToArray($originalSourceText, $sourceFormat);
        $sourceTextArray = array_slice($originalSourceTextArray, $start, $totalToImport);
        $notImportedArray = [];
        foreach ($notImportedIndexes as $index) {
            array_push($notImportedArray, $sourceTextArray[$index]);
        }
        $notImported = "";
        if (count($notImportedArray) > 0) {
            $notImported = implode($notImportedArray);
            if (strtolower($sourceFormat) == 'marc') $notImported = '<?xml version="1.0" encoding="UTF-8"?><collection xmlns="http://www.loc.gov/MARC21/slim">'
                . $notImported . '</collection>';
            if (strtolower($sourceFormat) == 'mods xml') $notImported = '<modsCollection xmlns="http://www.loc.gov/mods/v3">' . $notImported . '</modsCollection>';
            Session::put('notImportedArray', $notImported);
            Session::put('notImportedArrayFormat', $sourceFormat);
        }
        return $notImported;
    }

    private function originalSourceTextToArray($originalSourceText, $sourceFormat)
    {
        if ($sourceFormat == "BibTeX") {
            if (strpos($originalSourceText, '@') == 0) {
                $originalSourceText = "\r\n" . $originalSourceText;
            }
        }

        if (strtolower($sourceFormat) === 'marc') {
            return $this->splitMarcSourceText($originalSourceText);
        }

        $format_delimiter = ['mods xml' => '<mods', 'bibtex' => "\r\n@", 'endnote' => '%0', 'isi' => 'PT', 'ris' => 'TY', 'marc' => '<record'];

        if ($sourceFormat == "BibTeX") {
            $originalSourceText = str_replace("\r\n@", '####' . str_replace("\r\n", "", $format_delimiter[strtolower($sourceFormat)]), $originalSourceText);
            $stArray = explode('####', $originalSourceText);
            return preg_grep("/^" . "@" . "/i", $stArray);
        }

        $originalSourceText = str_replace($format_delimiter[strtolower($sourceFormat)], '####' . $format_delimiter[strtolower($sourceFormat)], $originalSourceText);
        $stArray = explode('####', $originalSourceText);
        if (in_array(strtolower($sourceFormat), ['mods xml', 'marc'])) {
            if (strtolower($sourceFormat) == 'mods xml') $stArray = preg_grep("/^" . "<modsCollection" . "/i", $stArray, PREG_GREP_INVERT);
            if (strtolower($sourceFormat) == 'marc') $stArray = preg_grep("/^" . "<collection" . "/i", $stArray, PREG_GREP_INVERT);
            return preg_grep("/^" . $format_delimiter[strtolower($sourceFormat)] . "/i", $stArray);
        }
        return preg_grep("/^" . $format_delimiter[strtolower($sourceFormat)] . "/i", $stArray);
    }

    /**
     * @param $sT
     * @return string
     */
    private
    function identifySourceFormat($sT)
    {  //sT = SourceText
        $xxx = $sT;
        return (preg_match("/^@\w+\s*\{[^ ,\r\n]* *, *[\r\n]/m", $sT)) ? "BibTeX" :
            ((preg_match("/^PT /m", $sT) && preg_match("/^ER *[\r\n]/m", $sT)) ? "ISI" :
                (((preg_match("/^TY  - /m", $sT) && preg_match("/^ER  -/m", $sT))
                    || (preg_match("/^TY -/m", $sT) && preg_match("/^ER -/m", $sT))) ? "RIS" :
                    ((preg_match("/^%0 /m", $sT)) ? "Endnote" :
                        ((preg_match("/<mods[^<>\r\n]*>/i", $sT) and preg_match("/<\/mods>/", $sT)) ? "MODS XML" :
                            (((preg_match("/<marc[^<>\r\n]*>/i", $sT) && preg_match("/<\/marc:record>/", $sT))
                                || (preg_match("/MARC[^<>\r\n]*>/i", $sT) && preg_match("/<\/record>/", $sT))) ? "MARC" :
                                (false))))));

        /** Note : how classification is done
         * -BibTeX records must start with the "@" sign, followed by a type specifier and an optional cite key (such as in '@article{steffens1988,')
         * -ISI records must at least contain the "PT" and "SO" tags and end with an "ER" tag
         * -RIS records must at least start with the "TY" tag and end with an "ER" tag (we'll only check for their presence, though)
         * -Endnote records must at least contain the "%0" tag  // Endnote tagged text aka Endnote Refer
         * -MODS XML records must at least contain the "<mods>...</mods>" root element
         */
    }

    public function settingExtraParams($request, $sourceFormat, $sourceText, $maxImport)
    {
        //setting the params fff
        return ($sourceFormat == "RIS") ? $this->countRecords($request, $sourceText, "TY  -", $maxImport, $sourceFormat)
            : (($sourceFormat == "ISI") ? $this->countRecords($request, $sourceText, "PT ", $maxImport, $sourceFormat) :
                (($sourceFormat == 'BibTeX') ? $this->countRecords($request, $sourceText, "\r\n}", $maxImport, $sourceFormat)
                    : (($sourceFormat == 'Endnote') ? $this->countRecords($request, $sourceText, "%0", $maxImport, $sourceFormat)
                        : (($sourceFormat == 'MARC') ? $this->countRecords($request, $sourceText, null, $maxImport, $sourceFormat)
                            : (($sourceFormat == 'MODS XML') ? $this->countRecords($request, $sourceText, "</mods>", $maxImport, $sourceFormat) : [0, 0, 0])))));

    }

    private function countRecords($request, $sourceText, $needle, $maxInput, $sourceFormat)
    {
        $recordsCount = $sourceFormat == 'MARC'
            ? count($this->splitMarcSourceText($sourceText))
            : substr_count($sourceText, (string) $needle);

        //add 1 if BibTex, because not all users enter also CR LF '\r\n'
        $recordsCount = ($sourceFormat == 'BibTeX' and $recordsCount == 0 and strpos($sourceText, '@') !== false) ? 1 : $recordsCount;

        ////setting the params
        $importValues = ($request['only'] != null && strpos($request['only'], '-'))
            ? explode('-', $request['only']) : [];

        //helper bool to prevent repetition
        $rangePresent = ($request['only'] != null && strpos($request['only'], '-') && is_numeric($importValues[1])
            && is_numeric($importValues[0]));

        $totalToImport = $rangePresent ? ($importValues[1] - $importValues[0] + ($importValues[0] > 0 ? 1 : 0)) : ((is_numeric($request['only']) && ($request['only'] > 0))
            ? intval($request['only']) : (($recordsCount <= $maxInput) ? $recordsCount : $maxInput));

        $start = $rangePresent ? ($importValues[0] > 0 ? ($importValues[0] - 1) : $importValues[0]) : 0;


        return ([$recordsCount, $totalToImport, $start]);
    }

    private function generateErrorMessage($recordsCount, $totImport, $maxImport, $start)
    {
        return ($totImport > $maxImport) ? __('Trying to import too much data ') . '( max = ' . $maxImport . ')'
            : (($start + $totImport > $recordsCount) ? __('End index out of range! ( max end index = ') . $recordsCount . ')'
                : (($totImport <= 0) ? __("wrong range! (should be like ' a - b ' where b > a)") : __("something went wrong") . " :)"));
    }

    private function splitMarcSourceText(string $sourceText): array
    {
        preg_match_all('/<(?:\w+:)?record\b[\s\S]*?<\/(?:\w+:)?record>/i', $sourceText, $matches);

        return $matches[0] ?? [];
    }

    /**
     * @param $sourceText
     * @param $sF
     * @return false|mixed|string
     */
    private
    function saveKeywords($ref, mixed $keywords)
    {
        if(!$this->importProfileService->shouldImportKeywords((string)$ref->source_library))return true;
        $keywordsText = $this->normalizeImportedKeywords($keywords);

        if ($keywordsText !== '') {
            $keywords = explode(';', $keywordsText);
            $sourceKeywords = $keywords;
            $evidence = [];
            $keywords = array_merge($keywords, $this->deriveImportKeywords($keywords, (string) $ref->source_library, $evidence));

            foreach ($keywords as $k) {
                if (trim($k) != '') {
                    $savedKeyword = $this->resolveImportedKeyword(trim($k, " \t\n\r"), (string) $ref->source_library);
                    if ($savedKeyword instanceof Keyword) {
                        $ref->keywordItems()->syncWithoutDetaching([$savedKeyword->id]);
                    } elseif ($savedKeyword !== true) {
                        return $savedKeyword;
                    }
                }
            }
            \Illuminate\Support\Facades\DB::afterCommit(function () use ($ref, $sourceKeywords, $evidence) {
                try {
                    app(\Yarm\Yarm\Services\ExtensionRegistry::class)->dispatch('import.keywords-persisted', $ref, $sourceKeywords, $evidence);
                } catch (\Throwable $error) {
                    \Illuminate\Support\Facades\Log::warning('Import keyword evidence recording failed.', ['ref_id'=>$ref->id,'error'=>$error->getMessage()]);
                }
            });
        }
        //no keywords present
        return true;
    }

    private function normalizeImportedKeywords(mixed $keywords): string
    {
        if (is_array($keywords)) {
            $keywords = implode(';', array_filter(array_map(
                static fn ($value) => is_scalar($value) ? trim((string) $value) : '',
                $keywords
            )));
        }

        return is_scalar($keywords) ? trim((string) $keywords) : '';
    }

    private function deriveImportKeywords(array $keywords, string $source = '', ?array &$evidence = null): array
    {
        $normalizedKeywords = array_map(
            fn ($keyword) => $this->normalizeImportedKeyword((string) $keyword),
            $keywords
        );
        $derivedKeywords = [];
        $evidence = [];
        $profile = app(ImportProfileService::class)->profileForSource($source);
        $result = app(ExtensionRegistry::class)->apply('import.keyword-derivation',
            ['codes'=>[], 'evidence'=>[]], $normalizedKeywords, $profile, 'profile');
        $derivedKeywords = $result['codes'];
        $evidence = $result['evidence'];
        foreach ((array) ($profile['keyword_derivation_rules'] ?? []) as $rule) {
            foreach ((array) ($rule['prefixes'] ?? []) as $prefix) {
                $prefix = $this->normalizeImportedKeyword((string) $prefix);
                foreach ($normalizedKeywords as $keyword) {
                    if ($prefix !== '' && !str_starts_with($keyword, $prefix.' ')) continue;
                    $value = $prefix === '' ? $keyword : substr($keyword, strlen($prefix)+1);
                    foreach ((array) ($rule['values'] ?? []) as $match => $codes) {
                        if ($value === $this->normalizeImportedKeyword((string) $match)) {
                            $derivedKeywords = array_merge($derivedKeywords, (array) $codes);
                            $evidence[] = ['keyword'=>$keyword,'derived'=>(array)$codes,'rule'=>'profile.keyword_derivation_rules','location'=>$value];
                        }
                    }
                }
            }
        }

        $result = app(ExtensionRegistry::class)->apply('import.keyword-derivation',
            ['codes'=>$derivedKeywords, 'evidence'=>$evidence], $normalizedKeywords, $profile, 'legacy');
        $evidence = $result['evidence'];
        return array_values(array_unique($result['codes']));
    }

    private function normalizeImportedKeyword(string $keyword): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $keyword) ?? ''));
    }

    private function resolveImportedKeyword(string $keywordText, string $source = '')
    {
        $resolved = app(ExtensionRegistry::class)->first('import.keyword-resolve', $keywordText, $source);
        if ($resolved === true) return true;
        if ($resolved instanceof Keyword) return $resolved;
        $keyword_searchNames = KeywordController::findKeywordInNames($keywordText);
        $presentInDbNames = $keyword_searchNames->count() === 1 ? $keyword_searchNames[0] : null;
        $storedKeyword = KeywordController::searchInKeywordTranslation($keywordText);

        if ($storedKeyword) {
            return $storedKeyword;
        }

        $keyword = new Keyword();
        if ($presentInDbNames != null) {
            $keyword->name = $presentInDbNames->name . ' ' . $presentInDbNames->first_name;
            $keyword->name_id = $presentInDbNames->id;
        } else {
            $keyword->name = $keywordText;
        }

        [$keyword_save, $saved_keyword] = KeywordController::saveKeywordWithChecks($keyword);
        if ($keyword_save != true) {
            return $keyword_save;
        }

        return $saved_keyword;
    }

    private function checkIfDataAlreadyExist(
        $data,
        Ref $ref,
        $illustrator,
        $translator,
        array $importData,
        string $source
    )
    {
        $foundInDB = $this->checkOnHashAndIDS($ref);
        $profile = $this->importProfileService->profileForSource($source ?: (string) ($ref->source_library ?? ''));

        if (!($profile['update_existing_by_title'] ?? false)) {
            return count($foundInDB) > 0 ? 'Already in DB' : 200;
        }

        if (count($foundInDB) <= 1) {
            $matchFields = (array) data_get(
                $profile,
                'update_existing.match_fields',
                ['title', 'year', 'language_target_id']
            );
            $query = Ref::query();
            foreach ($matchFields as $field) {
                $field = trim((string) $field);
                if ($field !== '') {
                    $query->where($field, '=', $ref->{$field});
                }
            }
            $alreadyPresent = $query->get();
        }

        if (isset($alreadyPresent) && count($alreadyPresent) > 0) {
            $existingRef = Ref::find($alreadyPresent[0]->id);
            if ($existingRef === null) {
                return 200;
            }

            if ($this->importProfileService->sourceMatchesProfile((string) $existingRef->source_library, $profile)) {
                return 'Already in DB';
            }

            try {
                $result = $this->updateData($ref, $existingRef, $illustrator, $translator, $importData, $profile);
                return isset($result)
                    ? $result
                    : ['status' => 'Updated', 'ref_id' => (int) $existingRef->id];
            } catch (\Throwable $e) {
                return ('Error at update: ' . $e->getMessage());
            }
        }

        return 200;
    }

    private
    function checkOnHashAndIDS($ref)
    {
        return $this->importDuplicateCheckService->checkOnHashAndIds(
            $ref,
            $ref->getAttribute('import_hash_author')
        );
    }

    private
    function lookForIDS($source_library)
    {
        return $this->importDuplicateCheckService->lookForIds((string) $source_library);
    }

    private
    function updateData($ref, $existingRef, $illustrator, $translator, $importData, array $profile)
    {
        //get existing Ref ready for update
        $gettingRefReady = $this->gettingRefReady($ref, $existingRef, $importData, $profile);
        $ref = $gettingRefReady[0];
        $existingRef = $gettingRefReady[1];
        $existingRef->save();

        //check if there are names to add - don't update names already present!
        if ((!isset($existingRef->RolesWithNames()['illustrator'][0]) && $illustrator != '')
            || (!isset($existingRef->RolesWithNames()['translator'][0]) && $translator != '')
        ) {
            try {
                $this->addNamesAndUpdateName_toImportedRef($importData, $existingRef->id);
            } catch (\Throwable $e) {
                return [('Error on AddNames: ' . $e->getMessage()), true];
            }
        }

        //check if we have to add places
        try {
            $this->checkIfImportedPlaceHasGeoPlace($ref, $existingRef);
        } catch (\Throwable $e) {
            return [('Error on Check Places: ' . $e->getMessage()), true];
        }

        if ((bool) data_get($profile, 'update_existing.add_translation_groups', false)) {
            app(\Yarm\Yarm\Services\ImportTranslationGroupService::class)->linkConfiguredGroups($existingRef);
        }

    }

    private
    function gettingRefReady($ref, $existingRef, $importData, array $profile)
    {
        //syncing new ref with existing ref
        $syncRefAndExistingRef = $this->syncRefAndExistingRef(
            $ref,
            $existingRef,
            $importData['keywords'] ?? null,
            $profile
        );
        $ref = $syncRefAndExistingRef[0];
        $existingRef = $syncRefAndExistingRef[1];

        $syncRefAndExistingRefWithImportData = $this->syncRefAndExistingRefWithImportData(
            $ref,
            $existingRef,
            $importData,
            $profile
        );
        $ref = $syncRefAndExistingRefWithImportData[0];
        $existingRef = $syncRefAndExistingRefWithImportData[1];

        foreach ((array) data_get($profile, 'update_existing.replace_fields', []) as $field) {
            $field = trim((string) $field);
            if ($field !== '') {
                $existingRef->{$field} = $ref->{$field};
            }
        }

        foreach ((array) data_get($profile, 'update_existing.set_fields', []) as $field => $value) {
            if ($field === 'status' || $field === 'status_id') {
                $existingRef->status_id = app(ReferenceDataResolver::class)->statusId($value);
            } else {
                $existingRef->{$field} = $value;
            }
        }

        return [$ref, $existingRef];
    }

    private
    function syncRefAndExistingRef($ref, $existingRef, mixed $keywords, array $profile)
    {
        $noteLabels = (array) data_get($profile, 'update_existing.note_labels', []);
        if ($ref->edition != '' && $existingRef->edition == '') {
            $existingRef->edition = $ref->edition;
        } elseif ($ref->edition != '') {
            $existingRef->notes .= (string) ($noteLabels['edition'] ?? 'Imported edition: ') . $ref->edition;
        }
        $importedKeywordIds = $this->resolveImportedKeywordIds($keywords, (string) ($profile['key'] ?? $ref->source_library));
        if ($importedKeywordIds !== []) {
            $existingRef->keywordItems()->syncWithoutDetaching($importedKeywordIds);
        }
        // Preserve incoming terms even when a profile defers every keyword.
        $sourceKeywords = array_values(array_filter(array_map('trim', explode(';', $this->normalizeImportedKeywords($keywords)))));
        if ($sourceKeywords !== [] && $this->importProfileService->shouldImportKeywords((string)($profile['key'] ?? $ref->source_library))) {
            \Illuminate\Support\Facades\DB::afterCommit(function () use ($existingRef, $sourceKeywords) {
                try {
                    app(ExtensionRegistry::class)->dispatch('import.keywords-persisted', $existingRef, $sourceKeywords, []);
                } catch (\Throwable $error) {
                    \Illuminate\Support\Facades\Log::warning('Import keyword evidence recording failed.', ['ref_id'=>$existingRef->id,'error'=>$error->getMessage()]);
                }
            });
        }

        if ($existingRef->series_title == '') {
            $seriesDelimiter = (string) ($profile['series_title_volume_delimiter'] ?? '');
            if ($seriesDelimiter !== '' && str_contains((string) $ref->series_title, $seriesDelimiter)) {
                [$existingRef->series_title, $existingRef->series_volume] = array_map(
                    'trim',
                    explode($seriesDelimiter, (string) $ref->series_title, 2)
                );
            } elseif ($ref->series_title != '') {
                $existingRef->series_title = $ref->series_title;
            }
        } elseif (isset($ref->series)) {
            $existingRef->notes = (isset($existingRef->notes) && trim($existingRef->notes) != '')
                ? ($existingRef->notes . ' - ' . (string) ($noteLabels['series'] ?? 'Imported series: ') . $ref->series)
                : ($ref->series);
        }
        if ($ref->notes != '') {
            if ($existingRef->notes != '')
                $existingRef->notes = (isset($existingRef->notes) && trim($existingRef->notes) != '')
                    ? ($existingRef->notes . ' - ' . $ref->notes) : $ref->notes;
        }
        return [$ref, $existingRef];
    }

    private
    function syncRefAndExistingRefWithImportData($ref, $existingRef, $importData, array $profile)
    {
        $this->applyConfiguredImportGenreMap($existingRef, $importData, $profile);
        $noteLabels = (array) data_get($profile, 'update_existing.note_labels', []);

        if ($ref->physical_description != '') {
            if ($existingRef->physical_description == '') {
                $existingRef->physical_description = $ref->physical_description;
            } elseif ($existingRef->notes != '') {
                $existingRef->notes .= ' - ' . (string) ($noteLabels['physical_description'] ?? 'Imported physical description: ') . $ref->physical_description;
            } else {
                $existingRef->notes .= (string) ($noteLabels['physical_description'] ?? 'Imported physical description: ') . $ref->physical_description;
            }
        }

        if ($existingRef->source_library == '') {
            $existingRef->source_library = $ref->source_library;
        } elseif (strpos($existingRef->source_library, $ref->source_library) === false) {
            $existingRef->source_library .= '; ' . $ref->source_library;
        }

        return [$ref, $existingRef];
    }

    private function applyConfiguredImportGenreMap($ref, array $importData, array $profile): void
    {
        if (empty($importData['genre'])) {
            return;
        }

        $genre = (string) $importData['genre'];
        $map = (array) ($profile['genre_map'] ?? []);
        if (array_key_exists($genre, $map)) {
            $ref->genre_id = app(ReferenceDataResolver::class)->genreId($map[$genre]);
        } elseif (array_key_exists('*', $map)) {
            $ref->genre_id = app(ReferenceDataResolver::class)->genreId($map['*']);
        }
    }

    private function addIdentifiers2Name($storedName, $Name, string $source = '')
    {
        //save GND-Identifier, isni, orcid)
        if (isset($Name['DE-588'])) {
            $storedName->GND_id = $this->normalizeImportedGndIdentifier((string) $Name['DE-588']);
        } elseif (isset($Name['VIAF']))
            $storedName->VIAF_id = $Name['VIAF'];
        elseif (isset($Name['isni']))
            $storedName->ISNI_id = $Name['isni'];
        elseif (isset($Name['orcid']))
            $storedName->ORCID_id = $Name['orcid'];
        $storedName->save();

        $config = (array) ($this->importProfileService->profileForSource($source)['name_authority_enrichment'] ?? []);
        $enabled = (bool) ($config['enabled'] ?? true);
        $fallbackSearchByName = (bool) ($config['fallback_search_by_name'] ?? false);

        if ($enabled && (!isset($storedName->VIAF_id) || $fallbackSearchByName
            || (config('yarm-gnd.enabled', false) && trim((string) $storedName->GND_id) !== ''))) {
            app(NameAuthorityEnrichmentService::class)->enrichName($storedName, $fallbackSearchByName);
        }

        return $storedName;
    }

    private function normalizeImportedGndIdentifier(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (preg_match('~https?://d-nb\.info/gnd/([A-Za-z0-9Xx-]+)~', $value, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('/\b([0-9]{6,}[0-9Xx]?)\b/u', $value, $matches) === 1) {
            return $matches[1];
        }

        return strtok($value, ' ') ?: null;
    }

    /**
     * @param $importData
     * @param $id
     */
    private
    function addNamesAndUpdateName_toImportedRef($importData, $id, string $source = '')
    {
        $roles = Role::get();
        foreach ($roles as $role) {
            if (isset($importData[$role['name']]) && $importData[$role['name']] !== null) {
                $arrayNames = [];
                $names = explode("; ", $importData[$role['name']]);

                $i = 0;
                foreach ($names as $name) {
                    // MODS may preserve a direct authority URI instead of the
                    // parenthesized MARC authority notation used below.
                    $name = preg_replace('~ \*\*nameId = https?://(?:www\.)?viaf\.org/viaf/(\d+)/?\s*$~i', ' **nameId = (VIAF)$1', $name);
                    $nameTmp = explode(', ', $name, 2);
                    $arrayNames[$i][$role['name'] . '_surname'] = $nameTmp[0];

                    if (isset($nameTmp[1])) {
                        if (strpos($nameTmp[1], ' **nameId = (') !== false) {
                            $firstNameAndId = explode(' **nameId = (', $nameTmp[1]);
                            $identifier = explode(')', $firstNameAndId[1]);
                            $arrayNames[$i][$identifier[0]] = $identifier[1];
                            $arrayNames[$i][$role['name'] . '_first_name'] = $firstNameAndId[0];
                        } else {
                            if (!empty($nameTmp[1]))
//                                if (strpos($nameTmp[1], ' **nameId = ') !== false) {
//                                    $firstNameAndEmptyId = explode(' **nameId = ', $nameTmp[1]);
//                                    $arrayNames[$i][$role['name'] . '_first_name'] = $firstNameAndEmptyId[0];
//                                } else
                                $arrayNames[$i][$role['name'] . '_first_name'] = $nameTmp[1];
                            else
                                $arrayNames[$i][$role['name'] . '_first_name'] = '';
                        }
                    } else {
                        $arrayNames[$i][$role['name'] . '_first_name'] = null;
                        if (strpos($nameTmp[0], ' **nameId = (') !== false) {
                            $surnameAndId = explode(' **nameId = (', $nameTmp[0]);
                            $identifier = explode(')', $surnameAndId[1]);
                            $arrayNames[$i][$identifier[0]] = $identifier[1];
                            $arrayNames[$i][$role['name'] . '_surname'] = $surnameAndId[0];
                        }
                    }

                    $i++;
                }

                if (count($arrayNames) >= 1) {
                    $i = 1;
                    $seenNameIds = [];
                    foreach ($arrayNames as $name2) {
                        $newName_ref = new Name_ref;
                        $identifiers = [];
                        foreach (['DE-588'=>'GND_id','VIAF'=>'VIAF_id','isni'=>'ISNI_id','orcid'=>'ORCID_id'] as $key=>$field) {
                            if (!empty($name2[$key])) $identifiers[$field] = $key === 'DE-588'
                                ? $this->normalizeImportedGndIdentifier((string) $name2[$key]) : trim((string) $name2[$key]);
                        }
                        $reviewEvidence = null;
                        $storedName = app(\Yarm\Yarm\Services\BibliographicEntityLookup::class)->importedPerson(
                            $name2[$role['name'] . '_surname'], $name2[$role['name'] . '_first_name'], $identifiers,
                            $source, (string) ($importData['marc_record_identifier'] ?? ''), $reviewEvidence
                        );
                        if ($reviewEvidence !== null) {
                            $reviewRef = Ref::findOrFail($id);
                            if (!str_contains((string) $reviewRef->notes, $reviewEvidence)) {
                                $reviewRef->notes = trim((string) $reviewRef->notes)."\n\n".$reviewEvidence;
                                $reviewRef->save();
                            }
                        }
                        if ($storedName == null) {
                            $newName = new Name;
                            $newName->name = $name2[$role['name'] . '_surname'];
                            $newName->first_name = $name2[$role['name'] . '_first_name'];
                            $newName->save();
                            $newName_ref->name_id = $newName->id;
                            $storedName = $newName;
                        } else {
                            $newName_ref->name_id = $storedName->id;
                        }

                        $newName_ref->role_id = $role['id'];
                        $newName_ref->ref_id = $id;;
                        $newName_ref->position = $i;

                        $storedName = $this->addIdentifiers2Name($storedName, $name2, $source);
                        // MARC can repeat a person in 100 and 700 for the same
                        // role. Preserve authority data, but only one role link.
                        if (isset($seenNameIds[$storedName->id])) continue;
                        $seenNameIds[$storedName->id] = true;
                        $newName_ref->save();
                        $i++;
                    }
                }
            }
        }
    }

    /**
     * @param $ref
     */
    private
    function checkIfImportedPlaceHasGeoPlace($ref, $existingRef)
    {
        $place_id = null;
        $place_original_id = null;

        if (!isset($ref->id) && isset($existingRef->id)) {
            $ref->id = $existingRef->id;
        }

        if (isset($ref['place'])) {
            $place = self::reducePlaces($ref['place']);
        }
        if (isset($ref['place_original_title'])) {
            $place_original = self::reducePlaces($ref['place_original_title']);
        }

        if (isset($place_original)) {
            $geoPlaceOriginalId = $this->findGeoPlace($place_original);
        }

        if (isset($place)) {
            $geoPlaceId = $this->findGeoPlace($place);
        }

        $foundRef = Place_ref::where('ref_id', '=', $ref->id)->first();
        if (isset($foundRef)) {
            if (isset($geoPlaceId) || isset($geoPlaceOriginalId)) {
                if (isset($geoPlaceId))
                    $foundRef->place_id = $geoPlaceId->id;
                if (isset($geoPlaceOriginalId))
                    $foundRef->place_original_id = $geoPlaceOriginalId->id;
                $foundRef->save();
            }
        } else {
            if (isset($geoPlaceId) || isset($geoPlaceOriginalId)) {
                $newPlaceRef = [];
                if (isset($geoPlaceId))
                    $newPlaceRef['place_id'] = $geoPlaceId->id;
                if (isset($geoPlaceOriginalId))
                    $newPlaceRef['place_original_id'] = $geoPlaceOriginalId->id;
                $newPlaceRef['ref_id'] = $ref->id;
                Place_ref::updateOrCreate($newPlaceRef);
            }
        }
    }

    public
    static function reducePlaces($place)
    {

        return (strpos($place, ';') ? explode(';', $place)[0]
            : (strpos($place, ';') ? explode(';', $place)[0]
                : (strpos($place, ' etc.') ? explode(' etc.', $place)[0] : $place)));
    }

    private
    function findGeoPlace($place)
    {
        return app(PlaceSelectionResolver::class)->resolve($place);

    }

    public
    static function addIdToImportGroup($ref, string $groupName)
    {
        $groupName = trim($groupName);
        if ($groupName === '') {
            return;
        }

        if (Group::where('name', '=', $groupName)->first() != null) {
            $groupId = Group::where('name', '=', $groupName)->first()->id;
            $refGroup = new Group_ref();
            $refGroup->group_id = $groupId;
            $refGroup->ref_id = $ref->id;
            $refGroup->timestamps = true;
            $refGroup->save();
        }
    }


    /** @deprecated Use ImportTranslationGroupService::linkConfiguredGroups(). */
    public static function addIdToDLITGroup($ref)
    {
        app(ImportTranslationGroupService::class)->linkConfiguredGroups($ref);
    }

    private
    function savingRef($ref)
    {
        try {
            app(\Yarm\Yarm\Services\ImportEditionNormalizer::class)->apply($ref);
            $ref->timestamps = true;
            $importHashAuthor = $ref->getAttribute('import_hash_author');
            $attributes = $ref->getAttributes();
            unset($attributes['import_hash_author']);
            $ref->setRawAttributes($attributes);
            $success = $ref->save();
            $ref->setAttribute('import_hash_author', $importHashAuthor);
            return [$success, $ref];
        } catch (\Throwable $e) {
            return ['Error 1( saving ref ): ' . $e->getMessage(), $ref];
        }
    }

    private
    function fillingAssociatedTables($importData, $ref, $source)
    {
        try {
            //save Keywords
            if ($this->importProfileService->shouldImportKeywords((string) $source)) {
                $saveKeywords = $this->saveKeywords($ref, $importData['keywords'] ?? null);
                if ($saveKeywords !== true) {
                    return $saveKeywords;
                }
            }
        } catch (\Throwable $e) {
            return ('Error ( saving keywords, imported ref ): ' . $e->getMessage());
        }
        //add persons and roles to names and roles
        try {
            $this->addNamesAndUpdateName_toImportedRef($importData, $ref->id, (string) $source);
            // Contributor resolution may append a reviewed selection receipt.
            // Keep this instance current before cover and post-import repairs.
            $ref->refresh();
        } catch (\Throwable $e) {
            return ('Error 2 ( adding or updating names, imported ref ): ' . $e->getMessage());
        }

        try {
            $this->checkIfImportedPlaceHasGeoPlace($ref, null);
        } catch (\Throwable $e) {
            return ('Error 3 ( checking if imported place has GeoPlace): ' . $e->getMessage());
        }

        //store identifiers to table and run configured source downloads
        $storeIdentifiers = $this->storeIdentifiersToTableAndDownloadCover($importData, $ref, $source);
        if ($storeIdentifiers != 200) return $storeIdentifiers;
        //all went good
        return 200;
    }

//convert diff. formats -> xml -> mods

    private
    function storeIdentifiersToTableAndDownloadCover($importData, $ref, $source)
    {
        //store identifiers to table
        if (isset($importData['identifier'])) {
            $identifierHandling = $this->identifierHandlingForSource((string) $source);

            foreach ($importData['identifier'] as $key => $value) {
                foreach ($value as $id) {
                    if ($key == 'isbn' || $key == 'issn') {

                        $newId = $this->buildIdentifierForISBN($ref, $id, $key);

                        try {
                            $success = $newId->save();
                            if (($identifierHandling['download_cover_for_isbn'] ?? false) === true && $key == 'isbn') {
                                $success = $this->tryToDownloadCover($id, $ref, $identifierHandling);
                            }

                        } catch (\Throwable $e) {
                            return ('Error 4 (trying to download cover): ' . $e->getMessage());
                        }
                    } elseif ($key == 'url') {
                        foreach ($this->expandImportedUrlIdentifiers((string) $id) as $urlId) {
                            $newId = $this->buildIdentifierForUrl($ref, $urlId, $key, $identifierHandling);
                            try {
                                $success = $newId->save();
                                if (($identifierHandling['download_files_for_url'] ?? false) === true) {
                                    $errorEs = $this->tryToDownloadConfiguredImportFile((string) $newId->value, $ref, $identifierHandling);
                                    if ($errorEs !== Null) {
                                        FileController::sendMailOnError($errorEs[0], $errorEs[1], $errorEs[2], $errorEs[3]);
                                        return ('Error 5a (trying to save imported file in Elasticsearch): ' . $errorEs[2]);
                                    }
                                }
                            } catch (\Throwable $e) {
                                return ('Error 4 (saving URL): ' . $e->getMessage());
                            }
                        }
                    } else {

                        $identifierTypeName = $this->identifierTypeNameForImportedKey((string) $key, (string) $source);

                        if ($identifierTypeName !== null) {
                            //build new identifier
                            $newId = $this->buildIdentifier($ref, $source, $identifierTypeName, $id);
                            try {
                                $success = $newId->save();
                                $errorEs = Null;
                                if (($identifierHandling['download_files_for_url'] ?? false) === true && $key == 'url') {
                                    $errorEs = $this->tryToDownloadConfiguredImportFile($id, $ref, $identifierHandling);
                                    if ($errorEs !== Null) {
                                        FileController::sendMailOnError($errorEs[0], $errorEs[1], $errorEs[2], $errorEs[3]);
                                    return ('Error 5a (trying to save imported file in Elasticsearch): ' . $errorEs[2]);
                                    }
                                }
                            } catch (\Throwable $e) {
                                return ('Error 5b (trying to download imported file): ' . $e->getMessage());
                            }
                        }
                    }
                }
            }
        }
        //went successful
        return 200;
    }

    private function identifierTypeNameForImportedKey(string $key, string $source): ?string
    {
        $profile = $this->importProfileService->profileForSource($source);
        $aliases = (array) ($profile['identifier_type_aliases'] ?? []);
        $identifierTypeName = (string) ($aliases[mb_strtolower($key)] ?? $key);

        return Identifier_type::where('name', '=', $identifierTypeName)->exists()
            ? $identifierTypeName
            : null;
    }

    private function expandImportedUrlIdentifiers(string $identifier): array
    {
        $arrayUrl = explode('. Url: ', $identifier, 2);
        if (!isset($arrayUrl[1])) {
            return array_values(array_filter(array_map('trim', preg_split('/\s*;\s*(?=https?:\/\/)/i', $identifier) ?: [])));
        }

        $comment = $arrayUrl[0];
        $urls = array_values(array_filter(array_map('trim', preg_split('/\s*;\s*(?=https?:\/\/)/i', $arrayUrl[1]) ?: [])));

        return array_map(
            static fn ($url) => $comment . '. Url: ' . $url,
            $urls
        );
    }

    private function identifierHandlingForSource(string $source): array
    {
        $profile = $this->importProfileService->profileForSource($source);
        $config = $profile['identifier_handling'] ?? [];

        return is_array($config) ? $config : [];
    }

    private
    function buildIdentifierForUrl($ref, $id, $key, array $identifierHandling = [])
    {
        $arrayUrl = explode('. Url: ', $id);
        if (isset($arrayUrl[1])) {
            $url = $arrayUrl[1];
            $comment = $arrayUrl[0];
        } else {
            $url = $id;
            $comment = '';
        }

        [$url, $configuredComment, $matchedConfiguredPrefix] = $this->stripConfiguredIdentifierPrefix($url, $identifierHandling);
        if ($matchedConfiguredPrefix) {
            $comment = $configuredComment;
        } else {
            $comment = $this->normalizeConfiguredIdentifierComment($comment, $identifierHandling);
        }

        $newId = new Identifier;
        $newId['ref_id'] = $ref->id;
        $newId['identifier_type_id'] = Identifier_type::where('name', '=', strtoupper($key))->first()->id;
        $newId['value'] = $url;
        $newId['comment'] = $comment;
        $newId->timestamps = true;
        return $newId;
    }

    private function stripConfiguredIdentifierPrefix(string $value, array $identifierHandling): array
    {
        foreach ((array) ($identifierHandling['url_value_prefixes'] ?? []) as $prefix => $comment) {
            $prefix = (string) $prefix;
            if ($prefix === '') {
                continue;
            }

            $position = strpos($value, $prefix);
            if ($position !== false) {
                return [
                    substr($value, $position + strlen($prefix)),
                    (string) $comment,
                    true,
                ];
            }
        }

        return [$value, '', false];
    }

    private function normalizeConfiguredIdentifierComment(string $comment, array $identifierHandling): string
    {
        $normalizedComment = strtolower(trim($comment));
        if ($normalizedComment === '') {
            return '';
        }

        if (in_array($normalizedComment, $this->genericIdentifierCommentsAsUrl(), true)) {
            return '';
        }

        foreach ((array) ($identifierHandling['url_value_prefixes'] ?? []) as $prefix => $configuredComment) {
            $prefixLabel = strtolower(trim(rtrim((string) $prefix, ': ')));
            if ($prefixLabel !== '' && $normalizedComment === $prefixLabel) {
                return (string) $configuredComment;
            }
        }

        return $comment;
    }

    private function genericIdentifierCommentsAsUrl(): array
    {
        return array_map(
            static fn ($label) => strtolower(trim((string) $label)),
            (array) config('yarm-import.identifier_display.link_comments_as_url', [])
        );
    }

    private
    function buildIdentifierForISBN($ref, $id, $key)
    {
        $newId = new Identifier;
        $newId['ref_id'] = $ref->id;
        $newId['identifier_type_id'] = Identifier_type::where('name', '=', strtoupper($key))->first()->id;
        $newId['value'] = $id;
        $newId['comment'] = '';
        $newId->timestamps = true;
        return $newId;
    }

    private
    function buildIdentifier($ref, $source, $key, $id)
    {
        $newId = new Identifier;
        $newId['ref_id'] = $ref->id;
        $newId['identifier_type_id'] = Identifier_type::where('name', '=', $key)->first()->id;
        $newId['value'] = $id;

        [$newId['value'], $newId['comment']] = $this->stripConfiguredIdentifierPrefix(
            (string) $id,
            $this->identifierHandlingForSource((string) $source)
        );

        $newId->timestamps = true;
        return $newId;
    }

    private function resolveImportedKeywordIds(mixed $keywords, string $source = ''): array
    {
        if($source!==''&&!$this->importProfileService->shouldImportKeywords($source))return [];
        $keywordsText = $this->normalizeImportedKeywords($keywords);
        if ($keywordsText === '') {
            return [];
        }

        $keywordIds = [];
        foreach (explode(';', $keywordsText) as $rawKeyword) {
            $keyword = trim($rawKeyword, " \t\n\r");
            if ($keyword === '') {
                continue;
            }

            $resolved = app(ExtensionRegistry::class)->first('import.keyword-resolve', $keyword, $source);
            if ($resolved === true) continue;
            if ($resolved instanceof Keyword) {
                $keywordIds[] = $resolved->id;
                continue;
            }

            $keywordSearchNames = KeywordController::findKeywordInNames($keyword);
            $presentInDbNames = $keywordSearchNames->count() === 1 ? $keywordSearchNames[0] : null;
            $storedKeyword = KeywordController::searchInKeywordTranslation($keyword);

            if (!$storedKeyword) {
                $newKeyword = new Keyword();
                if ($presentInDbNames != null) {
                    $newKeyword->name = $presentInDbNames->name . ' ' . $presentInDbNames->first_name;
                    $newKeyword->name_id = $presentInDbNames->id;
                } else {
                    $newKeyword->name = $keyword;
                }

                [$keywordSave, $savedKeyword] = KeywordController::saveKeywordWithChecks($newKeyword);
                if ($keywordSave !== true || $savedKeyword === null) {
                    continue;
                }

                $storedKeyword = $savedKeyword;
            }

            $keywordIds[] = $storedKeyword->id;
        }

        return array_values(array_unique(array_filter($keywordIds)));
    }

    private
    function tryToDownloadCover($isbn, $ref, array $identifierHandling = [])
    {
        if (strlen($isbn) > 10) {
            try {
                $coverUrl = (string) ($identifierHandling['cover_url'] ?? '');
                if ($coverUrl === '') {
                    return false;
                }
                $cover = file_get_contents(str_replace('{isbn}', (string) $isbn, $coverUrl));
            } catch (\Throwable $e) {
                return false;
            }

            $pattern = "/^content-type\s*:\s*(.*)$/i";
            if (($header = array_values(preg_grep($pattern, $http_response_header))) && (preg_match($pattern, $header[0], $match) !== false)) {
                $content_type = $match[1];
            }

            $extension = 'jpg';
            $author = (isset($ref->RolesWithNames()['author'][0]['name'])) ? $ref->RolesWithNames()['author'][0]['name'] : null;
            $id = $ref->id;

            $newFile = new file;
            $newFile['ref_id'] = $id;
            $newFile['comment'] = (string) ($identifierHandling['cover_comment'] ?? '');
            $newFile['license_id'] = app(ReferenceDataResolver::class)->licenseId('All rights reserved');
            $newFile->timestamps = true;
            try {
                $success = $newFile->save();
                if ($success) {
                    $file_id = $newFile->id;
                    $fileName = FileController::createFilename($author, $file_id, $id, $extension);
                    //update name
                    $newFile['name'] = $fileName;
                    $newFile->timestamps = true;
                    $newFile->save();
                    //save to storage
                    FileController::uploadsStorage()->put(FileController::getUploadsPath($fileName), $cover);
                }
            } catch (\Throwable $e) {
                return false;
            }

        }


    }

    private
    function tryToDownloadConfiguredImportFile($url, $ref, array $identifierHandling = [])
    {
        $extension = null;
        $comment = null;
        foreach ((array) ($identifierHandling['file_download_url_rules'] ?? []) as $rule) {
            if (!is_array($rule)) {
                continue;
            }

            $contains = (string) ($rule['contains'] ?? '');
            if ($contains !== '' && strpos($url, $contains) !== false) {
                $extension = (string) ($rule['extension'] ?? '');
                $comment = (string) ($rule['comment'] ?? '');
                break;
            }
        }

        if ($extension === null || $extension === '') {
            return null;
        }

        try {
            $fileContent = file_get_contents(html_entity_decode($url));
        } catch (\Throwable $e) {
            return null;
        }

        $author = (isset($ref->RolesWithNames()['author'][0]['name'])) ? $ref->RolesWithNames()['author'][0]['name'] : null;
        $id = $ref->id;

        $newFile = new file;
        $newFile['ref_id'] = $id;
        $newFile['comment'] = $comment;
        $newFile['license_id'] = app(ReferenceDataResolver::class)->licenseId('All rights reserved');
        try {
            $success = $newFile->save();
            if ($success) {
                $file_id = $newFile->id;
                $fileName = FileController::createFilename($author, $file_id, $id, $extension);
                //update name
                $newFile['name'] = $fileName;
                $newFile->timestamps = true;
                $newFile->save();
                //save to storage
                FileController::uploadsStorage()->put(FileController::getUploadsPath($fileName), $fileContent);
            }
        } catch (\Throwable $e) {
            return ['ImportController - storeFile ToDisk - ', 'Error saving File!', $e, $id];
        }
        $searchIndex = app(SearchIndex::class);
        if ($searchIndex->available()) {
            try {
                $searchIndex->indexFile($newFile);
            } catch (\Throwable $e) {
                return ['ImportController - storeFilesToElasticSearch - ', 'Error saving File to Elasticsearch!', $e, $newFile->id];
            }
        }
    }

    public
    function goingToEdit($refId)
    {
        $ref = Ref::find($refId);

        abort_if(!RefController::checkIfUserHasPermissionForID($ref, 'edit-ref', 'edit-only-own-ref', 'edit-only-group-ref'), 403);

        if ($ref === null) {
            return [404, ''];
        } else {
            $names = $ref->RolesWithNames();

            $redirect['redirect'] = null;
            $redirect['pageUrl'] = null;
            $redirect['page'] = null;

            $data = [
                'ref' => $ref,
                'names' => $names,
                'redirect' => $redirect
            ];
            return [200, $data];
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public
    function index()
    {
        $recentImportRuns = $this->importRunService->recent('yarm');
        $backgroundImportsAvailable = $this->importRunService->backgroundImportsAvailable();

        return view('yarm::ydbviews.import.import', compact('recentImportRuns', 'backgroundImportsAvailable'));
    }
}
