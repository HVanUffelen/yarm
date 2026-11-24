<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;

class ImportWorkflowService
{
    private array $synchronizationPending = [];
    public function handle(
        Request $request,
        callable $convertDelimitedFormatsToMods,
        callable $convertMarcToMods,
        callable $convertModsToYarm,
        callable $writeDataToDb,
        callable $goToEdit
    ) {
        $result = $this->process(
            $request,
            $convertDelimitedFormatsToMods,
            $convertMarcToMods,
            $convertModsToYarm,
            $writeDataToDb
        );

        if (!$result['success']) {
            return back()->withInput()->with('alert-danger', $result['message']);
        }

        if ($result['single_ref_redirect']) {
            if (!empty($result['synchronization_pending'])) {
                $request->session()->flash('alert-warning', __('Record imported; LOD synchronization pending.'));
            }
            $request->session()->flash('successMsg', 'xxx');
            [$permitted, $data] = $goToEdit($result['ref_id']);

            return ($permitted === 404)
                ? Redirect::to('/')->with('alert-danger', 'ID ' . $result['ref_id'] . ': ' . __('Not Found') . '!')
                : Redirect::to(strtolower(config('yarm.sys_name')) . '/refs/' . $result['ref_id'] . '/edit');
        }

        if ($result['alert'] === 'danger') {
            return back()->withInput()->with('alert-danger', $result['message']);
        }

        if ($result['alert'] === 'warning') {
            return back()->with('alert-warning', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    public function process(
        Request $request,
        callable $convertDelimitedFormatsToMods,
        callable $convertMarcToMods,
        callable $convertModsToYarm,
        callable $writeDataToDb,
        ?callable $progress = null
    ): array {
        $source = $request->input('datasource', '');
        if (($reason = app(ImportProfileService::class)->importDisabledReason(is_string($source) ? $source : '')) !== null) {
            return $this->failedResult($reason);
        }
        $this->synchronizationPending = [];
        [$importFormats, $risIsiEndnoteBibtex, $maxImport, $sourceText, $sourceFormat, [$recordsCount, $totalToImport, $start]] = $this->settingBasicParams($request);

        if (!$sourceText) {
            return $this->failedResult(__('No Data to import!'));
        }

        if (!$sourceFormat) {
            return $this->failedResult(__('Error: unknown Format!'));
        }

        if (!in_array($sourceFormat, $importFormats, true)) {
            return $this->failedResult(__('Error: Wrong Format!'));
        }

        if ((int) $totalToImport > $maxImport || ($start + $totalToImport) > $recordsCount || $totalToImport <= 0) {
            return $this->failedResult($this->generateErrorMessage($recordsCount, $totalToImport, $maxImport, $start));
        }

        if ((count($request->files) > 0) && ($request->records != null)) {
            return $this->failedResult(__("Pay attention! Import records either by ' pasting the records ' or by ' adding the file '"));
        }

        try {
            $sourceText = normalizer_normalize($sourceText);
            $originalSourceText = $sourceText;
            $this->reportProgress($progress, [
                'source_format' => $sourceFormat,
                'total' => $totalToImport,
                'processed' => 0,
                'message' => __('Preparing selected import records.'),
            ]);

            $sourceTextForImport = $this->sourceTextForSelectedRange($sourceText, $sourceFormat, $start, $totalToImport, $recordsCount);
            $this->reportProgress($progress, [
                'source_format' => $sourceFormat,
                'total' => $totalToImport,
                'processed' => 0,
                'message' => __('Converting selected import records.'),
            ]);

            $sourceText = in_array($sourceFormat, $risIsiEndnoteBibtex, true)
                ? $convertDelimitedFormatsToMods($sourceTextForImport, $sourceFormat)
                : (($sourceFormat === 'MARC') ? $convertMarcToMods($sourceTextForImport) : $sourceTextForImport);
            $importDataArray = $convertModsToYarm($sourceText, $sourceFormat, $sourceTextForImport);
        } catch (\Throwable $e) {
            Log::warning('YARM import conversion failed', [
                'source_format' => $sourceFormat,
                'exception' => $e->getMessage(),
            ]);

            return $this->failedResult(__('Error: Data not well formatted'), $sourceFormat, $totalToImport);
        }

        $this->reportProgress($progress, [
            'source_format' => $sourceFormat,
            'total' => $totalToImport,
            'processed' => 0,
            'message' => __('Importing selected records.'),
        ]);

        [$notImportedIndexes, $alreadyInDb, $presentInDB, $updated, $importCounter, $refId, $skippedByFilter, $skippedMissingTitle, $syncPending, $failedCount, $failedRecords] = array_pad(
            $writeDataToDb($importDataArray, $request, 0, $totalToImport, $progress),
            11,
            0
        );
        try {
            app(ExtensionRegistry::class)->dispatch('import.records-processed', $source);
        } catch (\Throwable $error) {
            Log::warning('Post-import report generation failed.', ['source'=>$source,'error'=>$error->getMessage()]);
        }
        $skippedTotal = (int) $alreadyInDb + (int) $skippedByFilter + (int) $skippedMissingTitle;

        if ((int) $failedCount === 0 && (strpos((string) $refId, 'Error') !== false || $refId === '-1')) {
            return $this->failedResult($refId, $sourceFormat, $totalToImport);
        }

        try {
            $notImported = $this->buildNotImported($notImportedIndexes, $originalSourceText, $sourceFormat, $start, $totalToImport);
        } catch (\Throwable $e) {
            Log::warning('YARM not-imported export build failed', [
                'source_format' => $sourceFormat,
                'exception' => $e->getMessage(),
            ]);

            return $this->failedResult(__('Error: Data not well formatted'), $sourceFormat, $totalToImport);
        }

        $message = $this->buildReturnMessage(
            $totalToImport,
            $importCounter,
            $updated,
            $alreadyInDb,
            $presentInDB,
            (int) $skippedByFilter,
            (int) $skippedMissingTitle
        );
        $imported = max($importCounter - $alreadyInDb - $updated, 0);
        $this->synchronizationPending = is_array($syncPending) ? $syncPending : [];
        if ($this->synchronizationPending !== []) {
            $message .= '<br>'.__('Record imported; LOD synchronization pending.');
        }
        if ((int) $failedCount > 0) {
            $message .= '<br>- '.(int) $failedCount.' '.__('datasets failed to import. Successfully committed records were retained.');
            $result = $this->successfulResult($message, $sourceFormat, $totalToImport, $totalToImport,
                $imported, $updated, $skippedTotal, '', $notImported, false, 'danger');
            $result['success'] = false;
            $result['failed'] = (int) $failedCount;
            $result['failed_records'] = is_array($failedRecords) ? $failedRecords : [];
            return $result;
        }

        if ($imported === 0 && $updated === 0 && $alreadyInDb > 0) {
            $message = __('No new records were imported. One or more selected records already exist.') . '<br>' . $message;
            return $this->successfulResult($message, $sourceFormat, $totalToImport, $totalToImport, 0, 0, $skippedTotal, '', $notImported, false, 'warning');
        }

        if ($importCounter === 1 && $alreadyInDb === 0 && $updated === 0 && $recordsCount === 1) {
            return $this->successfulResult($message, $sourceFormat, $totalToImport, $totalToImport, $imported, $updated, $skippedTotal, $refId, $notImported, true);
        }

        if ($importCounter === 0 && $skippedTotal === 0 && $updated === 0) {
            return $this->failedResult(__('Error (Unknown): no Data imported!'), $sourceFormat, $totalToImport);
        }

        if ($importCounter === 0 && $updated === 0 && $skippedTotal !== 0) {
            return $this->successfulResult($message, $sourceFormat, $totalToImport, $totalToImport, $imported, $updated, $skippedTotal, '', $notImported, false, 'danger');
        }

        return $this->successfulResult($message, $sourceFormat, $totalToImport, $totalToImport, $imported, $updated, $skippedTotal, $refId, $notImported);
    }

    private function failedResult(string $message, ?string $sourceFormat = null, int $total = 0): array
    {
        return [
            'success' => false,
            'alert' => 'danger',
            'message' => $message,
            'source_format' => $sourceFormat,
            'total' => $total,
            'processed' => 0,
            'imported' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => $total > 0 ? $total : 1,
            'ref_id' => '',
            'skipped_records' => '',
            'single_ref_redirect' => false,
        ];
    }

    private function successfulResult(
        string $message,
        string $sourceFormat,
        int $total,
        int $processed,
        int $imported,
        int $updated,
        int $skipped,
        $refId,
        string $skippedRecords,
        bool $singleRefRedirect = false,
        string $alert = 'success'
    ): array {
        return [
            'success' => true,
            'synchronization_pending' => $this->synchronizationPending,
            'alert' => $alert,
            'message' => $message,
            'source_format' => $sourceFormat,
            'total' => $total,
            'processed' => $processed,
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => 0,
            'ref_id' => is_numeric($refId) ? (int) $refId : '',
            'skipped_records' => $skippedRecords,
            'single_ref_redirect' => $singleRefRedirect,
        ];
    }

    private function buildReturnMessage(
        $totalToImport,
        $importCounter,
        $updated,
        $alreadyInDb,
        $presentInDB,
        int $skippedByFilter = 0,
        int $skippedMissingTitle = 0
    ): string
    {
        $importCounter = $importCounter - $alreadyInDb - $updated;

        return '- ' . __('Total') . ' ' . __('datasets') . ': ' . $totalToImport . ' <br>- '
            . ($importCounter == 0 ? __("no") : $importCounter) . ' ' . __('Dataset' . ($importCounter > 1 ? "s" : "")) . ' ' . __('imported') . '  <br>- '
            . ($updated == 0 ? __("no") : $updated) . ' ' . __('Dataset' . ($updated > 1 ? "s" : "")) . ' ' . __("updated") . '  <br>- '
            . ($alreadyInDb == 0 ? __("no") : $alreadyInDb) . ' ' . __("Dataset" . ($alreadyInDb > 1 ? "s" : ""))
            . ' ' . __('already in DB') . ' ' . ($presentInDB == '' ? "" : "</br> " . (substr_count($presentInDB, ',') + 1) . " " . __('dataset'
                    . ((substr_count($presentInDB, ',') + 1) > 1 ? "s " : " ")) . __('present') . " (ID('s) : " . $presentInDB . " )")
            . ($skippedByFilter === 0 ? '' : '  <br>- ' . $skippedByFilter . ' ' . __('Dataset' . ($skippedByFilter > 1 ? "s" : "")) . ' ' . __('skipped by import profile'))
            . ($skippedMissingTitle === 0 ? '' : '  <br>- ' . $skippedMissingTitle . ' ' . __('Dataset' . ($skippedMissingTitle > 1 ? "s" : "")) . ' ' . __('skipped because the title is missing'));
    }

    private function settingBasicParams(Request $request): array
    {
        $formatConfig = (array) config('yarm-import.formats', []);
        $importFormats = (array) ($formatConfig['accepted'] ?? []);
        $risIsiEndnoteBibtex = (array) ($formatConfig['convert_to_mods'] ?? []);

        $maxImport = (auth()->user() && auth()->user()->can('admin')) ? 10000 : config('yarm.maximum_import');
        $sourceText = app(ImportSourceReader::class)->read($request);
        $sourceFormat = ($sourceText != null) ? $this->identifySourceFormat($sourceText) : null;

        [$recordsCount, $totalToImport, $start] = ($sourceText != null && $sourceFormat != null)
            ? $this->settingExtraParams($request, $sourceFormat, $sourceText, $maxImport)
            : [0, 1, 0];

        return [$importFormats, $risIsiEndnoteBibtex, $maxImport, $sourceText, $sourceFormat, [$recordsCount, $totalToImport, $start]];
    }

    private function buildNotImported($notImportedIndexes, $originalSourceText, $sourceFormat, $start, $totalToImport): string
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
            if (strtolower($sourceFormat) == 'marc') {
                $notImported = '<?xml version="1.0" encoding="UTF-8"?><collection xmlns="http://www.loc.gov/MARC21/slim">' . $notImported . '</collection>';
            }
            if (strtolower($sourceFormat) == 'mods xml') {
                $notImported = '<modsCollection xmlns="http://www.loc.gov/mods/v3">' . $notImported . '</modsCollection>';
            }
            Session::put('notImportedArray', $notImported);
            Session::put('notImportedArrayFormat', $sourceFormat);
        }

        return $notImported;
    }

    private function sourceTextForSelectedRange(string $sourceText, string $sourceFormat, int $start, int $totalToImport, int $recordsCount): string
    {
        if ($start === 0 && $totalToImport >= $recordsCount) {
            return $sourceText;
        }

        $records = array_values($this->originalSourceTextToArray($sourceText, $sourceFormat));
        $selectedRecords = array_slice($records, $start, $totalToImport);
        $selectedSourceText = implode('', $selectedRecords);

        if (strtolower($sourceFormat) === 'marc') {
            return '<?xml version="1.0" encoding="UTF-8"?><collection xmlns="http://www.loc.gov/MARC21/slim">' . $selectedSourceText . '</collection>';
        }

        if (strtolower($sourceFormat) === 'mods xml') {
            return '<modsCollection xmlns="http://www.loc.gov/mods/v3">' . $selectedSourceText . '</modsCollection>';
        }

        return $selectedSourceText;
    }

    private function reportProgress(?callable $progress, array $attributes): void
    {
        if ($progress !== null) {
            $progress($attributes);
        }
    }

    private function originalSourceTextToArray($originalSourceText, $sourceFormat)
    {
        $lineFormats = [
            'bibtex' => '@[a-z]+\s*[\{(]',
            'ris' => 'TY\s+-\s',
            'isi' => 'PT\s+',
            'endnote' => '%0\s+',
        ];
        $format = strtolower($sourceFormat);
        if (isset($lineFormats[$format])) {
            $text = str_replace(["\r\n", "\r"], "\n", $originalSourceText);
            $marker = $lineFormats[$format];
            $chunks = preg_split('/^(?=[ \t]*'.$marker.')/mi', $text, -1, PREG_SPLIT_NO_EMPTY);
            return array_values(array_filter(array_map('ltrim', $chunks),
                static fn ($chunk) => preg_match('/^'.$marker.'/i', $chunk)));
        }
        if (strtolower($sourceFormat) === 'marc') {
            return $this->splitMarcSourceText($originalSourceText);
        }

        $formatDelimiter = ['mods xml' => '<mods', 'bibtex' => "\r\n@", 'endnote' => '%0', 'isi' => 'PT', 'ris' => 'TY', 'marc' => '<record'];

        $originalSourceText = str_replace($formatDelimiter[strtolower($sourceFormat)], '####' . $formatDelimiter[strtolower($sourceFormat)], $originalSourceText);
        $stArray = explode('####', $originalSourceText);
        if (in_array(strtolower($sourceFormat), ['mods xml', 'marc'], true)) {
            if (strtolower($sourceFormat) == 'mods xml') {
                $stArray = preg_grep("/^" . "<modsCollection" . "/i", $stArray, PREG_GREP_INVERT);
            }
            if (strtolower($sourceFormat) == 'marc') {
                $stArray = preg_grep("/^" . "<collection" . "/i", $stArray, PREG_GREP_INVERT);
            }
            return preg_grep("/^" . $formatDelimiter[strtolower($sourceFormat)] . "/i", $stArray);
        }
        return preg_grep("/^" . $formatDelimiter[strtolower($sourceFormat)] . "/i", $stArray);
    }

    private function identifySourceFormat($sourceText)
    {
        return (preg_match("/^@\w+\s*\{[^ ,\r\n]* *, *[\r\n]/m", $sourceText)) ? "BibTeX" :
            ((preg_match("/^PT /m", $sourceText) && preg_match("/^ER *[\r\n]/m", $sourceText)) ? "ISI" :
                (((preg_match("/^TY  - /m", $sourceText) && preg_match("/^ER  -/m", $sourceText))
                    || (preg_match("/^TY -/m", $sourceText) && preg_match("/^ER -/m", $sourceText))) ? "RIS" :
                    ((preg_match("/^%0 /m", $sourceText)) ? "Endnote" :
                        ((preg_match("/<mods[^<>\r\n]*>/i", $sourceText) and preg_match("/<\/mods>/", $sourceText)) ? "MODS XML" :
                            (((preg_match("/<marc[^<>\r\n]*>/i", $sourceText) && preg_match("/<\/marc:record>/", $sourceText))
                                || (preg_match("/MARC[^<>\r\n]*>/i", $sourceText) && preg_match("/<\/record>/", $sourceText))) ? "MARC" :
                                false)))));
    }

    private function settingExtraParams(Request $request, $sourceFormat, $sourceText, $maxImport): array
    {
        return ($sourceFormat == "RIS") ? $this->countRecords($request, $sourceText, "TY  -", $maxImport, $sourceFormat)
            : (($sourceFormat == "ISI") ? $this->countRecords($request, $sourceText, "PT ", $maxImport, $sourceFormat)
                : (($sourceFormat == 'BibTeX') ? $this->countRecords($request, $sourceText, "\r\n}", $maxImport, $sourceFormat)
                    : (($sourceFormat == 'Endnote') ? $this->countRecords($request, $sourceText, "%0", $maxImport, $sourceFormat)
                        : (($sourceFormat == 'MARC') ? $this->countRecords($request, $sourceText, null, $maxImport, $sourceFormat)
                            : (($sourceFormat == 'MODS XML') ? $this->countRecords($request, $sourceText, "</mods>", $maxImport, $sourceFormat) : [0, 0, 0])))));
    }

    private function countRecords(Request $request, $sourceText, $needle, $maxInput, $sourceFormat): array
    {
        $recordsCount = in_array(strtolower($sourceFormat), ['bibtex', 'ris', 'isi', 'endnote'], true)
            ? count($this->originalSourceTextToArray($sourceText, $sourceFormat))
            : ($sourceFormat == 'MARC'
            ? count($this->splitMarcSourceText($sourceText))
            : substr_count($sourceText, (string) $needle));

        $importValues = ($request['only'] != null && strpos($request['only'], '-'))
            ? explode('-', $request['only']) : [];

        $rangePresent = ($request['only'] != null && strpos($request['only'], '-') && is_numeric($importValues[1] ?? null)
            && is_numeric($importValues[0] ?? null));

        $totalToImport = $rangePresent ? ($importValues[1] - $importValues[0] + ($importValues[0] > 0 ? 1 : 0)) : ((is_numeric($request['only']) && ($request['only'] > 0))
            ? intval($request['only']) : (($recordsCount <= $maxInput) ? $recordsCount : $maxInput));

        $start = $rangePresent ? ($importValues[0] > 0 ? ($importValues[0] - 1) : $importValues[0]) : 0;

        return [$recordsCount, $totalToImport, $start];
    }

    private function generateErrorMessage($recordsCount, $totalToImport, $maxImport, $start): string
    {
        return ($totalToImport > $maxImport) ? __('Trying to import too much data ') . '( max = ' . $maxImport . ')'
            : (($start + $totalToImport > $recordsCount) ? __('End index out of range! ( max end index = ') . $recordsCount . ')'
                : (($totalToImport <= 0) ? __("wrong range! (should be like ' a - b ' where b > a)") : __("something went wrong") . " :)"));
    }

    private function splitMarcSourceText(string $sourceText): array
    {
        preg_match_all('/<(?:\w+:)?record\b[\s\S]*?<\/(?:\w+:)?record>/i', $sourceText, $matches);

        return $matches[0] ?? [];
    }
}
