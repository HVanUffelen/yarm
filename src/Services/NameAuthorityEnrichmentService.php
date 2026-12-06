<?php

namespace Yarm\Yarm\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Yarm\Yarm\Models\Name;

class NameAuthorityEnrichmentService
{
    private ?string $completedViafId = null;
    private function wikidataGet(string $url,array $params=[])
    {
        $send=fn()=>Http::timeout(20)->acceptJson()->withUserAgent('YARM Wikidata querier')->get($url,$params);
        return app()->bound(\Yarm\Yarm\Contracts\WikidataRequestGate::class)
            ?app(\Yarm\Yarm\Contracts\WikidataRequestGate::class)->request($send):$send();
    }
    protected const FIELD_LENGTH_LIMITS = [
        'WIKIDATA_image' => 200,
    ];

    public function __construct(private NameAuthorityIdentifierRegistry $authorityIdentifiers)
    {
    }

    public function sync(
        Collection $rows,
        bool $dryRun = false,
        ?callable $progressCallback = null,
        bool $refresh = false
    ): Collection
    {
        return $rows
            ->map(function (array $row) use ($dryRun, $progressCallback, $refresh) {
                $result = $this->withViafDeferral($row, $dryRun, true, fn()=>$this->processRow($row, $dryRun), $refresh);

                if ($progressCallback !== null) {
                    $progressCallback($result);
                }

                return $result;
            });
    }

    protected function processRow(array $row, bool $dryRun): array
    {
        $row = $this->normalizeRow($row);

        $viafSearch = $this->findViafFromAutosuggest($row['name'], $row['first_name']);
        $viafNote = $viafSearch['note'] ?? null;
        if (($viafSearch['status']??'')==='error') return $this->buildResult($row,'error',$this->emptyIdentifiers($row),'viaf_autosuggest',$viafNote);

        if ($viafSearch['status'] === 'matched') {
            $identifiers = $this->getIdentifiersFromViaf((string) $viafSearch['viaf_id']);

            return $this->storeMatch($row, $identifiers, 'viaf_autosuggest', $dryRun);
        }

        $wikidataId = trim((string) ($row['WIKIDATA_id'] ?? ''));
        $wikidataSource = 'wikidata';

        if ($wikidataId === '') {
            $wikidataSearch = $this->findWikidataFromName($row['name'], $row['first_name']);

            if ($wikidataSearch['status'] === 'matched') {
                $wikidataId = (string) $wikidataSearch['wikidata_id'];
                $wikidataSource = 'wikidata_search';
                $viafNote = $this->combineNotes($viafNote, $wikidataSearch['note'] ?? null);
            } elseif ($wikidataSearch['status'] === 'ambiguous') {
                return $this->buildResult(
                    $row,
                    'ambiguous',
                    $this->emptyIdentifiers($row, ['found_WIKIDATA_id' => '']),
                    'wikidata_search',
                    $this->combineNotes($viafNote, $wikidataSearch['note'])
                );
            } else {
                $viafNote = $this->combineNotes($viafNote, $wikidataSearch['note'] ?? null);
            }
        }

        if ($wikidataId !== '') {
            try {
                $externalIdentifiers = $this->getExternalIdentifiersFromWikidata($wikidataId);
            } catch (\Throwable $exception) {
                return $this->buildResult(
                    $row,
                    'error',
                    $this->emptyIdentifiers($row, [
                        'found_WIKIDATA_id' => $wikidataSource === 'wikidata_search' ? $wikidataId : '',
                    ]),
                    $wikidataSource,
                    'Wikidata lookup failed: ' . $exception->getMessage()
                );
            }

            $identifiers = [
                'VIAF_id' => trim((string) ($externalIdentifiers['VIAF_id'] ?? '')),
                'WIKIDATA_id' => $wikidataId,
                'found_WIKIDATA_id' => $wikidataSource === 'wikidata_search' ? $wikidataId : '',
                'ISNI_id' => trim((string) ($externalIdentifiers['ISNI_id'] ?? '')),
                'GND_id' => trim((string) ($externalIdentifiers['GND_id'] ?? '')),
                'ORCID_id' => trim((string) ($externalIdentifiers['ORCID_id'] ?? '')),
            ];
            $identifiers = $this->mergeIdentifiers($this->getIdentifiersFromWikidata($wikidataId), $identifiers);

            if ($identifiers['VIAF_id'] !== '') {
                $identifiers = $this->mergeIdentifiers(
                    $this->getIdentifiersFromViaf($identifiers['VIAF_id']),
                    $identifiers
                );
            }

            if (trim((string) ($externalIdentifiers['VIAF_id'] ?? '')) !== '') {
                $resolutionNote = $wikidataSource === 'wikidata_search'
                    ? 'Resolved VIAF ambiguity via Wikidata.'
                    : 'Resolved via existing Wikidata id.';

                return $this->storeMatch(
                    $row,
                    $identifiers,
                    $wikidataSource === 'wikidata_search' ? 'wikidata_search_p214' : 'wikidata_p214',
                    $dryRun,
                    $this->combineNotes($viafNote, $resolutionNote)
                );
            }

            if ($wikidataSource === 'wikidata_search') {
                return $this->storeMatch(
                    $row,
                    $identifiers,
                    'wikidata_search',
                    $dryRun,
                    $this->combineNotes($viafNote, 'Resolved ambiguity by finding Wikidata, but no VIAF was present there.')
                );
            }
        }

        $note = $viafNote ?? 'No unambiguous VIAF match found.';
        if ($wikidataId !== '') {
            $note .= ' No VIAF id found in Wikidata.';
        }

        $status = in_array($viafSearch['status'], ['ambiguous', 'error'], true) ? $viafSearch['status'] : 'unresolved';

        return $this->buildResult(
            $row,
            $status,
            $this->emptyIdentifiers($row, [
                'found_WIKIDATA_id' => $wikidataSource === 'wikidata_search' ? $wikidataId : '',
            ]),
            $status === 'ambiguous' ? 'viaf_autosuggest' : null,
            $note
        );
    }

    public function enrichName(Name $name, bool $fallbackSearchByName = false, bool $dryRun = false, bool $refresh = false): array
    {
        return $this->withViafDeferral($this->rowFromName($name), $dryRun, $fallbackSearchByName,
            fn()=>$this->enrichNameNow($name, $fallbackSearchByName, $dryRun), $refresh);
    }

    private function withViafDeferral(array $row, bool $dryRun, bool $fallback, callable $operation, bool $refresh = false): array
    {
        return app(ViafRequestBudget::class)->forBackground(
            fn() => $this->withBackgroundViafDeferral($row, $dryRun, $fallback, $operation, $refresh));
    }

    /** Read-only person preparation for a transactional authority task adapter. */
    public function prepareAuthorityTask(Name $name, bool $fallback=false, bool $refresh=false, bool $verifyKnownViaf=false): array
    {
        return app(ViafRequestBudget::class)->forBackground(function()use($name,$fallback,$refresh,$verifyKnownViaf){
            app(ViafRequestBudget::class)->clearDeferral();
            if (!($verifyKnownViaf && preg_match('/^[1-9][0-9]*$/D',trim((string)$name->VIAF_id))) && config('yarm-gnd.enabled',false) && trim((string)$name->GND_id)!=='') {
                $prepared=app(GndPersonEnrichment::class)->prepare($name,$refresh);
                if (($prepared['status']??null)==='prepared') return ['provider'=>'gnd','prepared'=>$prepared];
                if (in_array($prepared['status']??'',['deferred','unavailable'],true) || (!empty($prepared['retry_at']) && $prepared['retry_at']>time())) {
                    return ['status'=>'deferred','retry_at'=>max(time()+30,(int)($prepared['retry_at']??time()+60))];
                }
            }
            $row=$this->rowFromName($name);
            $result=$this->withBackgroundViafDeferral($row,true,$fallback,
                fn()=>$this->enrichNameNow($name,$fallback,true),$refresh,true);
            if (($result['status']??null)==='deferred') {
                $result['retry_at']=app(ViafRequestBudget::class)->deferral()?->retryAt ?? time()+300;
            }
            return $result;
        });
    }

    private function withBackgroundViafDeferral(array $row, bool $dryRun, bool $fallback, callable $operation, bool $refresh, bool $skipGnd=false): array
    {
        $wikidataGate=app()->bound(\Yarm\Yarm\Contracts\WikidataRequestGate::class)?app(\Yarm\Yarm\Contracts\WikidataRequestGate::class):null;
        $wikidataGate?->clearDeferral();
        $this->completedViafId = null;
        if (!$skipGnd && config('yarm-gnd.enabled', false) && !empty($row['name_id'])) {
            $gndName = Name::find($row['name_id']);
            if ($gndName && trim((string) $gndName->GND_id) !== '') {
                $gnd = app(GndPersonEnrichment::class)->enrich($gndName, $dryRun, $refresh);
                if (in_array($gnd['status']??'',['deferred','unavailable'],true) || (!empty($gnd['retry_at']) && $gnd['retry_at']>time())) {
                    $gnd['retry_at']=max(time()+30,(int)($gnd['retry_at']??time()+60));
                    if (!$dryRun) {
                        try {app(GndPersonRetryService::class)->defer($gndName,(int)$gnd['retry_at'],$refresh);}
                        catch (\Throwable $error) {\Illuminate\Support\Facades\Log::warning('Could not persist GND person retry',['name_id'=>$gndName->id]);}
                    }
                    return $this->buildResult($this->rowFromName($gndName), 'deferred',
                        $this->emptyIdentifiers($this->rowFromName($gndName)), 'gnd_id',
                        'GND lookup deferred by shared throttle or provider backoff.') + ['retry_at'=>$gnd['retry_at']];
                }
                if (in_array($gnd['status'], ['updated', 'unchanged', 'would_update'], true)) {
                    $current = $gndName->fresh();
                    $displayFields = $current->only([
                        'alternative_names', 'xLink', 'nationality', 'gender',
                        'birth_year', 'death_year', 'WIKIDATA_image',
                    ]);
                    return $this->buildResult($this->rowFromName($current),
                        $gnd['status'], $this->emptyIdentifiers($this->rowFromName($current), $displayFields),
                        'gnd_id', 'GND enrichment completed; inherited external links retained in attributed notes. No VIAF request made.');
                }
            }
        }
        if (!config('yarm-viaf.lookups_enabled', true)) {
            return $this->buildResult($row, 'provider_disabled', $this->emptyIdentifiers($row), null, 'VIAF lookups are disabled by installation settings.');
        }
        $budget = app(ViafRequestBudget::class);
        $budget->clearDeferral();
        // Candidate rows and caller-held models may predate another import's
        // successful check. Read the shared stored person before spending quota.
        $name = !empty($row['name_id']) ? Name::find($row['name_id']) : null;
        if (!$refresh && $name && app(ViafCompletionReceipt::class)->has($name)) {
            $current = $this->rowFromName($name);
            $current['roles'] = $row['roles'] ?? '';
            $current['work_count'] = $row['work_count'] ?? 0;
            return $this->buildResult($current, 'already_checked', $this->emptyIdentifiers($current),
                'viaf_receipt', 'Reused completed VIAF check; no provider request made.');
        }
        if ($name && trim((string) $name->VIAF_id) !== '') {
            // Bulk tools must check the known cluster once, rather than repeat
            // a name search that may identify another person.
            $current = $this->rowFromName($name);
            $current['roles'] = $row['roles'] ?? '';
            $current['work_count'] = $row['work_count'] ?? 0;
            $operation = fn() => $this->storeMatch($current,
                $this->getIdentifiersFromViaf($current['VIAF_id']), 'viaf_id', $dryRun, 'Resolved via existing VIAF id.');
        }
        $blocked = $budget->beginLookup();
        try { $result = $blocked ? null : $operation(); }
        catch (\Throwable $error) { if (!$budget->deferral() && !$wikidataGate?->retryAt()) throw $error; $result = null; }
        if ($at=$wikidataGate?->retryAt()) {
            $reason=new ViafDeferred($at,'Wikidata lookup deferred by shared request policy.');
            if(!$dryRun&&!empty($row['name_id'])&&($person=Name::find($row['name_id'])))app(ViafNameRetryService::class)->defer($person,$fallback,$reason,$refresh);
            return $this->buildResult($row,'deferred',$this->emptyIdentifiers($row),'wikidata', $reason->getMessage())+['retry_at'=>$at];
        }
        if ($reason = $budget->deferral()) {
            if (!$dryRun && !empty($row['name_id']) && ($name = Name::find($row['name_id']))) {
                app(ViafNameRetryService::class)->defer($name, $fallback, $reason, $refresh);
            }
            return $this->buildResult($row, 'deferred', $this->emptyIdentifiers($row), null, $reason->getMessage());
        }
        return $result;
    }

    private function enrichNameNow(Name $name, bool $fallbackSearchByName, bool $dryRun): array
    {
        $row = $this->rowFromName($name);
        $identifiers = $this->emptyIdentifiers($row);
        $source = null;
        $note = null;

        if ($row['VIAF_id'] !== '') {
            $identifiers = $this->getIdentifiersFromViaf($row['VIAF_id']);
            return $this->storeMatch($row, $identifiers, 'viaf_id', $dryRun, 'Resolved via existing VIAF id.');
        }


        $viafSearch = ['status' => 'unresolved', 'note' => 'No authority identifier available.'];
        foreach ($this->authorityIdentifiers->all() as $identifier) {
            $field = $identifier['field'];
            if (trim((string) ($row[$field] ?? '')) === '') {
                continue;
            }

            $sourceKey = strtolower(preg_replace('/_id$/i', '', $field) ?? $field) . '_id';
            $viafSearch = $this->findViafFromSourceId($identifier['viaf_source'], (string) $row[$field]);
            $source = $sourceKey;
            if (!in_array($viafSearch['status'] ?? '', ['matched','error'],true)) {
                $viafSearch = $this->findViafFromNameMatchingIdentifier($row, $field);
                $source = $sourceKey . '_verified_name_search';
            }
            break;
        }

        if (($viafSearch['status'] ?? '') === 'matched') {
            $identifiers = $this->getIdentifiersFromViaf((string) $viafSearch['viaf_id']);
            return $this->storeMatch($row, $identifiers, $source, $dryRun, $viafSearch['note'] ?? null);
        }

        $note = $viafSearch['note'] ?? $note;

        // A temporary VIAF failure is not permission to search another provider.
        if (($viafSearch['status']??'')==='error') return $this->buildResult($row,'error',$identifiers,$source,$note);

        if ($fallbackSearchByName) return $this->processRow($row,$dryRun);

        if ($row['WIKIDATA_id'] !== '') {
            $identifiers = $this->mergeIdentifiers(
                $this->getIdentifiersFromWikidata($row['WIKIDATA_id']),
                $this->getExternalIdentifiersFromWikidata($row['WIKIDATA_id'])
            );

            if (($identifiers['VIAF_id'] ?? '') !== '') {
                $identifiers = $this->mergeIdentifiers(
                    $this->getIdentifiersFromViaf($identifiers['VIAF_id']),
                    $identifiers
                );
            }

            return $this->storeMatch($row, $identifiers, 'wikidata_id', $dryRun, 'Resolved via existing Wikidata id.');
        }

        return $this->buildResult(
            $row,
            in_array($viafSearch['status'] ?? '', ['ambiguous', 'error'], true) ? $viafSearch['status'] : 'unresolved',
            $identifiers,
            $source,
            $note
        );
    }

    protected function storeMatch(
        array $row,
        array $identifiers,
        string $source,
        bool $dryRun,
        ?string $note = null
    ): array
    {
        if ($reason = app(ViafRequestBudget::class)->deferral()) throw $reason;
        if(app()->bound(\Yarm\Yarm\Contracts\WikidataRequestGate::class)
            && app(\Yarm\Yarm\Contracts\WikidataRequestGate::class)->retryAt())throw new \RuntimeException('Wikidata lookup deferred; partial match not saved.');
        $status = $dryRun ? 'would_update' : 'updated';

        if (!$dryRun) {
            $name = Name::find($row['name_id']);

            if (!$name) {
                return $this->buildResult($row, 'error', $identifiers, $source, 'Name record not found.');
            }

            $changeLogEntries = [];
            $addedFields = [];
            $mergeLogEntries = [];
            $skippedLogEntries = [];
            $hadEnrichmentData = $this->hasExistingEnrichmentData($name);

            foreach ($identifiers as $field => $value) {
                if ($field === 'found_WIKIDATA_id') {
                    continue;
                }

                $value = $this->normalizeIdentifierForStorage($field, trim((string) $value), $skippedLogEntries);
                if ($value === '') {
                    continue;
                }

                if (in_array($field, ['xLink', 'alternative_names'], true)) {
                    $existingValue = trim((string) ($name->$field ?? ''));
                    [$mergedValue, $addedValues] = $this->mergeDelimitedValues($existingValue, $value);
                    $name->$field = $mergedValue;

                    if ($existingValue === '' && $mergedValue !== '') {
                        $addedFields[] = $field;
                    }

                    if ($addedValues !== []) {
                        $mergeLogEntries[] = $field . ': added ' . implode(', ', $addedValues);
                    }

                    continue;
                }

                $existingValue = trim((string) ($name->$field ?? ''));

                if ($existingValue === '') {
                    $name->$field = $value;
                    $addedFields[] = $field;
                    continue;
                }

                if ($existingValue !== $value) {
                    $changeLogEntries[] = $field . ': "' . $existingValue . '" -> "' . $value . '"';
                    $name->$field = $value;
                }
            }

            if ($addedFields !== [] || $changeLogEntries !== [] || $mergeLogEntries !== [] || $skippedLogEntries !== []) {
                $name->information = $this->appendInformationAudit(
                    (string) ($name->information ?? ''),
                    $hadEnrichmentData,
                    $addedFields,
                    $changeLogEntries,
                    $mergeLogEntries,
                    $skippedLogEntries
                );
            }

            $name->checked = 'auto';
            $name->auto_success = 'true';
            $name->information = app(ViafCompletionReceipt::class)->append($name, $this->completedViafId);

            try {
                $name->save();
            } catch (QueryException $exception) {
                return $this->buildResult(
                    $row,
                    'error',
                    $identifiers,
                    $source,
                    'Database save failed: ' . $exception->getMessage()
                );
            }
        }

        return $this->buildResult($row, $status, $identifiers, $source, $note);
    }

    protected function findViafFromAutosuggest(string $surname, string $firstName): array
    {
        $searchName = trim($surname . ', ' . $firstName, ' ,');

        if ($searchName === '') {
            return ['status' => 'unresolved', 'note' => 'Missing name components for VIAF lookup.'];
        }

        try {
            $suggestions = $this->getViafAutosuggest($searchName);
        } catch (\Throwable $exception) {
            return ['status' => 'error', 'note' => 'VIAF lookup failed: ' . $exception->getMessage()];
        }

        $personalResults = collect($suggestions['result'] ?? [])
            ->filter(fn ($result) => ($result['nametype'] ?? null) === 'personal')
            ->values();

        if ($personalResults->isEmpty()) {
            return ['status' => 'unresolved', 'note' => 'No VIAF personal match found for "' . $searchName . '".'];
        }

        $distinctIds = $personalResults->pluck('viafid')
            ->filter(fn ($viafId) => trim((string) $viafId) !== '')
            ->unique()
            ->values();

        if ($distinctIds->count() === 1) {
            return ['status' => 'matched', 'viaf_id' => (string) $distinctIds->first()];
        }

        return ['status' => 'ambiguous', 'note' => 'Multiple VIAF candidates: ' . $distinctIds->implode(', ')];
    }

    protected function findViafFromSourceId(string $source, string $identifier): array
    {
        $source = trim($source);
        $identifier = trim($identifier);

        if ($source === '' || $identifier === '') {
            return ['status' => 'unresolved', 'note' => 'Missing VIAF source identifier.'];
        }

        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->withUserAgent('YARM VIAF querier')
                ->get('https://viaf.org/viaf/sourceID/' . rawurlencode($source) . '|' . rawurlencode($identifier));
        } catch (\Throwable $exception) {
            return ['status' => 'error', 'note' => 'VIAF source-id lookup failed: ' . $exception->getMessage()];
        }

        if (!$response->successful()) {
            return ['status' => 'error', 'note' => 'VIAF source-id lookup failed with HTTP ' . $response->status() . '.'];
        }

        try {
            $record = $this->decodeViafCluster($response->body());
        } catch (\Throwable $exception) {
            return ['status' => 'error', 'note' => 'Invalid VIAF source-id response: ' . $exception->getMessage()];
        }
        $viafId = trim((string) ($record['viafID'] ?? ''));
        if ($viafId === '') {
            return ['status' => 'unresolved', 'note' => 'No VIAF match found for ' . $source . '|' . $identifier . '.'];
        }

        return [
            'status' => 'matched',
            'viaf_id' => $viafId,
            'note' => 'Resolved via ' . $source . '|' . $identifier . '.',
        ];
    }

    protected function findViafFromNameMatchingIdentifier(array $row, string $identifierField): array
    {
        $row = $this->normalizeRow($row);
        $identifier = trim((string) ($row[$identifierField] ?? ''));
        if ($identifier === '') {
            return ['status' => 'unresolved', 'note' => 'Missing authority identifier for verified VIAF name search.'];
        }

        $searchName = trim($row['name'] . ', ' . $row['first_name'], ' ,');
        $autosuggest = $this->getViafAutosuggest($searchName);
        $personalResults = collect($autosuggest['result'] ?? [])
            ->filter(fn ($result) => ($result['nametype'] ?? null) === 'personal')
            ->values();

        if ($personalResults->isEmpty()) {
            return ['status' => 'unresolved', 'note' => 'No VIAF personal match found for "' . $searchName . '".'];
        }

        $matches = $personalResults
            ->pluck('viafid')
            ->filter(fn ($viafId) => trim((string) $viafId) !== '')
            ->unique()
            ->map(function ($viafId) use ($identifierField, $identifier) {
                $identifiers = $this->getIdentifiersFromViaf((string) $viafId);
                $candidateIdentifier = $identifierField === 'GND_id'
                    ? $this->normalizeGndIdentifier((string) ($identifiers[$identifierField] ?? ''))
                    : trim((string) ($identifiers[$identifierField] ?? ''));

                return $candidateIdentifier === $identifier
                    ? (string) $viafId
                    : null;
            })
            ->filter()
            ->values();

        if ($matches->count() === 1) {
            return [
                'status' => 'matched',
                'viaf_id' => (string) $matches->first(),
                'note' => 'Resolved by VIAF name search verified against ' . $identifierField . ' ' . $identifier . '.',
            ];
        }

        if ($matches->count() > 1) {
            return ['status' => 'ambiguous', 'note' => 'Multiple VIAF candidates match ' . $identifierField . ': ' . $matches->implode(', ')];
        }

        return ['status' => 'unresolved', 'note' => 'No VIAF name-search candidate matched ' . $identifierField . ' ' . $identifier . '.'];
    }

    protected function findWikidataFromName(string $surname, string $firstName): array
    {
        $searchName = trim($firstName . ' ' . $surname);

        if ($searchName === '') {
            return ['status' => 'unresolved', 'note' => 'Missing name components for Wikidata lookup.'];
        }

        try {
            $response = $this->wikidataGet('https://www.wikidata.org/w/api.php', [
                    'action' => 'wbsearchentities',
                    'format' => 'json',
                    'language' => 'en',
                    'type' => 'item',
                    'continue' => 0,
                    'search' => $searchName,
                ]);
        } catch (\Throwable $exception) {
            return ['status' => 'error', 'note' => 'Wikidata search failed: ' . $exception->getMessage()];
        }

        if (!$response->successful()) {
            return ['status' => 'error', 'note' => 'Wikidata search failed with HTTP ' . $response->status() . '.'];
        }

        $searchResults = collect($response->json('search', []));
        if ($searchResults->isEmpty()) {
            return ['status' => 'unresolved', 'note' => 'No Wikidata match found for "' . $searchName . '".'];
        }

        $exactMatches = $searchResults
            ->map(function ($result) use ($searchName) {
                $normalizedSearchName = mb_strtolower($searchName);
                $label = mb_strtolower((string) ($result['label'] ?? ''));
                $aliases = collect($result['aliases'] ?? [])->map(fn ($alias) => mb_strtolower((string) $alias));
                $result['match_type'] = null;
                if ($label === $normalizedSearchName) {
                    $result['match_type'] = 'label';
                } elseif ($aliases->contains($normalizedSearchName)) {
                    $result['match_type'] = 'alias';
                }
                return $result;
            })
            ->filter(fn ($result) => $result['match_type'] !== null)
            ->values();

        $humanChecks = $exactMatches->map(function ($result) {
            $entityId = (string) ($result['id'] ?? '');
            $humanCheck = $this->checkWikidataEntityIsHuman($entityId);

            return [
                'id' => $entityId,
                'label' => (string) ($result['label'] ?? ''),
                'match_type' => (string) ($result['match_type'] ?? ''),
                'is_human' => $humanCheck['is_human'],
                'error' => $humanCheck['error'],
                'statement_count' => $humanCheck['statement_count'],
                'identifier_count' => $humanCheck['identifier_count'],
            ];
        })->values();

        $humanMatches = $humanChecks->filter(fn ($result) => $result['is_human'] === true)->values();

        if ($humanMatches->count() === 1) {
            return [
                'status' => 'matched',
                'wikidata_id' => (string) $humanMatches->first()['id'],
                'note' => 'Wikidata exact human ' . $humanMatches->first()['match_type'] . ' match: ' . $humanMatches->first()['id'],
            ];
        }

        if ($humanMatches->count() > 1) {
            $rankedMatches = $humanMatches
                ->sortByDesc(fn ($result) => $result['identifier_count'])
                ->sortByDesc(fn ($result) => $result['statement_count'])
                ->values();
            $bestMatch = $rankedMatches->first();
            $secondMatch = $rankedMatches->get(1);

            if (
                $bestMatch !== null
                && $secondMatch !== null
                && (
                    $bestMatch['statement_count'] > $secondMatch['statement_count']
                    || (
                        $bestMatch['statement_count'] === $secondMatch['statement_count']
                        && $bestMatch['identifier_count'] > $secondMatch['identifier_count']
                    )
                )
            ) {
                return [
                    'status' => 'matched',
                    'wikidata_id' => (string) $bestMatch['id'],
                    'note' => 'Wikidata heuristic human match: ' . $bestMatch['id']
                        . ' (statements ' . $bestMatch['statement_count']
                        . ', identifiers ' . $bestMatch['identifier_count'] . ')',
                ];
            }

            return [
                'status' => 'ambiguous',
                'note' => 'Multiple Wikidata candidates: '
                    . $humanMatches
                        ->map(fn ($result) => $result['id'] . ' [s=' . $result['statement_count'] . ', i=' . $result['identifier_count'] . ']')
                        ->implode(', '),
            ];
        }

        $humanCheckErrors = $humanChecks
            ->filter(fn ($result) => trim((string) ($result['error'] ?? '')) !== '')
            ->map(fn ($result) => $result['id'] . ': ' . $result['error'])
            ->implode('; ');
        $exactIds = $exactMatches->pluck('id')->implode(', ');

        if ($humanCheckErrors !== '') {
            return [
                'status' => 'unresolved',
                'note' => 'Exact Wikidata matches found (' . $exactIds . '), but human check failed: ' . $humanCheckErrors,
            ];
        }

        return [
            'status' => 'unresolved',
            'note' => $exactMatches->isNotEmpty()
                ? 'Exact Wikidata matches found (' . $exactIds . '), but none are human.'
                : 'No exact Wikidata human match found for "' . $searchName . '".',
        ];
    }

    protected function checkWikidataEntityIsHuman(string $wikidataId): array
    {
        if ($wikidataId === '') {
            return ['is_human' => false, 'error' => 'Missing entity id.', 'statement_count' => 0, 'identifier_count' => 0];
        }

        try {
            $response = $this->wikidataGet('https://www.wikidata.org/wiki/Special:EntityData/' . urlencode($wikidataId) . '.json');
        } catch (\Throwable $exception) {
            return ['is_human' => false, 'error' => $exception->getMessage(), 'statement_count' => 0, 'identifier_count' => 0];
        }

        if (!$response->successful()) {
            return ['is_human' => false, 'error' => 'HTTP ' . $response->status(), 'statement_count' => 0, 'identifier_count' => 0];
        }

        $allClaims = (array) data_get($response->json(), 'entities.' . $wikidataId . '.claims', []);
        $claims = (array) ($allClaims['P31'] ?? []);
        $statementCount = collect($allClaims)->sum(fn ($propertyClaims) => is_array($propertyClaims) ? count($propertyClaims) : 0);
        $identifierCount = collect($allClaims)->sum(function ($propertyClaims) {
            if (!is_array($propertyClaims)) {
                return 0;
            }
            return collect($propertyClaims)->filter(fn ($claim) => data_get($claim, 'mainsnak.datatype') === 'external-id')->count();
        });

        foreach ($claims as $claim) {
            if (data_get($claim, 'mainsnak.datavalue.value.id') === 'Q5') {
                return ['is_human' => true, 'error' => '', 'statement_count' => $statementCount, 'identifier_count' => $identifierCount];
            }
        }

        return ['is_human' => false, 'error' => '', 'statement_count' => $statementCount, 'identifier_count' => $identifierCount];
    }

    protected function getIdentifiersFromViaf(string $viafId): array
    {
        $identifiers = [
            'VIAF_id' => $viafId,
            'WIKIDATA_id' => '',
            'found_WIKIDATA_id' => '',
            'ISNI_id' => '',
            'GND_id' => '',
            'ORCID_id' => '',
            'alternative_names' => '',
            'xLink' => '',
            'nationality' => '',
            'gender' => '',
            'birth_year' => '',
            'death_year' => '',
            'WIKIDATA_image' => '',
        ];

        $data = $this->getViafCluster($viafId);

        if ($data === []) {
            return $identifiers;
        }

        $identifiers['alternative_names'] = $this->extractViafAlternativeNames($data);
        $identifiers['xLink'] = $this->extractViafXLinks($data);
        $identifiers['nationality'] = $this->extractViafNationality($data);
        $identifiers['gender'] = trim((string) data_get($data, 'fixed.gender', ''));
        $identifiers['birth_year'] = $this->normalizeYear(data_get($data, 'birthDate'));
        $identifiers['death_year'] = $this->normalizeYear(data_get($data, 'deathDate'));

        foreach ((array) data_get($data, 'sources.source', []) as $source) {
            if (!is_array($source)) {
                continue;
            }

            $content = (string) ($source['#text'] ?? $source['content'] ?? '');
            $nsid = trim((string) ($source['@nsid'] ?? $source['nsid'] ?? ''));

            if (str_starts_with($content, 'WKP') && $nsid !== '') {
                $identifiers['WIKIDATA_id'] = $nsid;
                $identifiers['found_WIKIDATA_id'] = $nsid;
            }
            foreach ($this->authorityIdentifiers->all() as $identifier) {
                $prefix = $identifier['content_prefix'];
                if (str_starts_with($content, $prefix)) {
                    $identifiers[$identifier['field']] = $identifier['extract_from'] === 'nsid'
                        ? $nsid
                        : ltrim(trim(substr($content, strlen($prefix))), '|');
                }
            }
        }

        foreach ((array) data_get($data, 'xLinks.xLink', []) as $xLink) {
            $link = is_array($xLink) ? (string) ($xLink['#text'] ?? $xLink['content'] ?? '') : (string) $xLink;
            if (str_contains($link, 'orcid.org/')) {
                $identifiers['ORCID_id'] = preg_replace('~^https?://orcid\.org/~', '', $link) ?? '';
                break;
            }
        }

        if ((string) ($data['viafID'] ?? '') === $viafId) $this->completedViafId = $viafId;
        return $identifiers;
    }

    public function getViafCluster(string $viafId): array
    {
        $viafId = trim($viafId);
        if ($viafId === '') {
            return [];
        }

        if (!preg_match('/^[1-9]\d*$/', $viafId)) {
            throw new \InvalidArgumentException('Invalid VIAF cluster identifier.');
        }
        $response = Http::timeout(20)->acceptJson()
            ->withUserAgent('YARM VIAF querier')
            ->get('https://viaf.org/viaf/' . $viafId);
        $response->throw();
        $cluster = $this->decodeViafCluster($response->body());
        if ((string) ($cluster['viafID'] ?? '') !== $viafId) {
            throw new \UnexpectedValueException('VIAF returned a different cluster identifier.');
        }
        return $cluster;
    }

    public function decodeViafCluster(string $body): array
    {
        $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        if (!is_array($decoded)) {
            throw new \UnexpectedValueException('Invalid VIAF cluster response.');
        }
        $normalize = function (mixed $value) use (&$normalize): mixed {
            if (!is_array($value)) return $value;
            $result = [];
            foreach ($value as $key => $item) {
                $key = is_string($key) ? preg_replace('/^ns\d+:/', '', $key) : $key;
                $result[$key] = $normalize($item);
            }
            return $result;
        };
        $decoded = $normalize($decoded);
        if (isset($decoded['abandoned_viaf_record'])) {
            $target = data_get($decoded, 'abandoned_viaf_record.redirect.directto');
            throw new \UnexpectedValueException('VIAF cluster is abandoned; replacement '
                . (string) $target . ' requires review.');
        }
        $cluster = $decoded['VIAFCluster'] ?? $decoded;
        if (!is_array($cluster) || !isset($cluster['viafID'])) {
            throw new \UnexpectedValueException('Invalid VIAF cluster response.');
        }
        return $cluster;
    }

    public function getViafAutosuggest(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $response = Http::timeout(20)->acceptJson()
            ->withUserAgent('YARM VIAF querier')
            ->get('https://viaf.org/viaf/AutoSuggest', ['query' => $query]);
        $response->throw();
        $decoded = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        if (!is_array($decoded) || !array_key_exists('result', $decoded)
            || ($decoded['result'] !== null && !is_array($decoded['result']))) {
            throw new \UnexpectedValueException('Invalid VIAF autosuggest response.');
        }
        return $decoded;
    }

    protected function getIdentifiersFromWikidata(string $wikidataId): array
    {
        $identifiers = [
            'VIAF_id' => '',
            'WIKIDATA_id' => $wikidataId,
            'found_WIKIDATA_id' => $wikidataId,
            'ISNI_id' => '',
            'GND_id' => '',
            'ORCID_id' => '',
            'alternative_names' => '',
            'xLink' => '',
            'nationality' => '',
            'gender' => '',
            'birth_year' => '',
            'death_year' => '',
            'WIKIDATA_image' => '',
        ];

        try {
            $response = $this->wikidataGet('https://www.wikidata.org/wiki/Special:EntityData/' . urlencode($wikidataId) . '.json');
        } catch (\Throwable) {
            return $identifiers;
        }

        if (!$response->successful()) {
            return $identifiers;
        }

        $claims = (array) data_get($response->json(), 'entities.' . $wikidataId . '.claims', []);
        $imageName = $this->extractWikidataStringClaim($claims, 'P18');
        if ($imageName !== '') {
            $identifiers['WIKIDATA_image'] = 'https://commons.wikimedia.org/wiki/Special:FilePath/' . rawurlencode($imageName);
        }
        $identifiers['birth_year'] = $this->extractWikidataYear($claims, 'P569');
        $identifiers['death_year'] = $this->extractWikidataYear($claims, 'P570');

        return $identifiers;
    }

    protected function getExternalIdentifiersFromWikidata(string $wikidataId): array
    {
        $identifiers = [
            'VIAF_id' => '',
            'WIKIDATA_id' => $wikidataId,
            'found_WIKIDATA_id' => $wikidataId,
            'ISNI_id' => '',
            'GND_id' => '',
            'ORCID_id' => '',
        ];

        try {
            $response = $this->wikidataGet('https://www.wikidata.org/wiki/Special:EntityData/' . urlencode($wikidataId) . '.json');
        } catch (\Throwable) {
            return $identifiers;
        }

        if (!$response->successful()) {
            return $identifiers;
        }

        $claims = (array) data_get($response->json(), 'entities.' . $wikidataId . '.claims', []);
        $identifiers['VIAF_id'] = $this->extractWikidataStringClaim($claims, 'P214');
        $identifiers['GND_id'] = $this->extractWikidataStringClaim($claims, 'P227');
        $identifiers['ISNI_id'] = $this->extractWikidataStringClaim($claims, 'P213');
        $identifiers['ORCID_id'] = $this->extractWikidataStringClaim($claims, 'P496');

        return $identifiers;
    }

    public function getWikidataExternalIdentifiers(string $wikidataId): array
    {
        return $this->getExternalIdentifiersFromWikidata($wikidataId);
    }

    protected function mergeIdentifiers(array $base, array $overlay): array
    {
        foreach ($overlay as $field => $value) {
            if (trim((string) $value) !== '') {
                $base[$field] = $value;
            }
        }

        return $base;
    }

    protected function extractViafAlternativeNames(array $data): string
    {
        $x400 = data_get($data, 'x400s.x400', []);
        if ($x400 === []) {
            return '';
        }

        if (!is_array($x400) || array_key_exists('datafield', $x400)) {
            $x400 = [$x400];
        }

        $names = collect($x400)
            ->map(function ($entry) {
                $subfields = data_get($entry, 'datafield.subfield', []);
                if ($subfields === []) {
                    return null;
                }

                if (!is_array($subfields) || array_key_exists('#text', $subfields) || array_key_exists('content', $subfields)) {
                    $subfields = [$subfields];
                }

                return collect($subfields)
                    ->map(fn ($subfield) => trim((string) ($subfield['#text'] ?? $subfield['content'] ?? '')))
                    ->filter()
                    ->implode(' ');
            })
            ->filter()
            ->map(fn ($name) => preg_replace('/\s+/u', ' ', trim((string) $name)) ?: trim((string) $name))
            ->unique()
            ->values();

        return $names->implode(';');
    }

    protected function extractViafXLinks(array $data): string
    {
        $xLinks = data_get($data, 'xLinks.xLink', []);
        if ($xLinks === []) {
            return '';
        }

        if (!is_array($xLinks) || is_string($xLinks) || array_key_exists('#text', $xLinks) || array_key_exists('content', $xLinks)) {
            $xLinks = [$xLinks];
        }

        return collect($xLinks)
            ->map(function ($xLink) {
                if (is_array($xLink)) {
                    return trim((string) ($xLink['#text'] ?? $xLink['content'] ?? ''));
                }
                return trim((string) $xLink);
            })
            ->filter()
            ->unique()
            ->implode(';');
    }

    protected function extractViafNationality(array $data): string
    {
        $nationality = data_get($data, 'nationalityOfEntity.data', []);

        if ($nationality === []) {
            return '';
        }

        if (is_array($nationality) && array_is_list($nationality)) {
            return trim((string) data_get($nationality, '0.text', ''));
        }

        return trim((string) data_get($nationality, 'text', ''));
    }

    protected function normalizeYear(mixed $value): string
    {
        $year = trim((string) $value);
        if ($year === '' || $year === '0') {
            return '';
        }
        if (preg_match('/^([+-]?\d{1,11})/', $year, $matches) === 1) {
            return ltrim($matches[1], '+');
        }
        return '';
    }

    protected function extractWikidataStringClaim(array $claims, string $property): string
    {
        foreach ((array) ($claims[$property] ?? []) as $claim) {
            $value = data_get($claim, 'mainsnak.datavalue.value');
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }
        return '';
    }

    protected function emptyIdentifiers(array $row, array $overrides = []): array
    {
        return array_merge([
            'VIAF_id' => trim((string) ($row['VIAF_id'] ?? '')),
            'WIKIDATA_id' => trim((string) ($row['WIKIDATA_id'] ?? '')),
            'found_WIKIDATA_id' => '',
            'ISNI_id' => trim((string) ($row['ISNI_id'] ?? '')),
            'GND_id' => trim((string) ($row['GND_id'] ?? '')),
            'ORCID_id' => trim((string) ($row['ORCID_id'] ?? '')),
            'alternative_names' => '',
            'xLink' => '',
            'nationality' => '',
            'gender' => '',
            'birth_year' => '',
            'death_year' => '',
            'WIKIDATA_image' => '',
        ], $overrides);
    }

    protected function combineNotes(?string ...$notes): string
    {
        return collect($notes)->filter(fn ($note) => trim((string) $note) !== '')->implode(' ');
    }

    protected function mergeDelimitedValues(string $existing, string $incoming, string $separator = ';'): array
    {
        $existingValues = collect(explode($separator, $existing))->map(fn ($value) => trim($value))->filter()->values();
        $incomingValues = collect(explode($separator, $incoming))->map(fn ($value) => trim($value))->filter()->values();
        $addedValues = $incomingValues->reject(fn ($value) => $existingValues->contains($value))->values()->all();
        $mergedValue = $existingValues->merge($incomingValues)->unique()->implode($separator);

        return [$mergedValue, $addedValues];
    }

    protected function appendInformationAudit(
        string $existingInformation,
        bool $hadEnrichmentData,
        array $addedFields,
        array $changes,
        array $mergeChanges = [],
        array $skippedChanges = []
    ): string {
        $timestamp = now()->format('Y-m-d H:i:s');
        $trimmedInformation = trim($existingInformation);
        $entries = [];
        $isCreation = !$hadEnrichmentData && $addedFields !== [] && !str_contains($trimmedInformation, 'Data created on');

        if ($isCreation) {
            $entries[] = '[' . $timestamp . '] Data created on ' . $timestamp . '.';
        }

        $updateEntries = array_merge($changes, $mergeChanges);
        if ($updateEntries !== [] && !$isCreation) {
            $entries[] = '[' . $timestamp . '] Data updated on ' . $timestamp . ': ' . implode('; ', $updateEntries);
        }

        if ($skippedChanges !== []) {
            $entries[] = '[' . $timestamp . '] Data skipped on ' . $timestamp . ': ' . implode('; ', $skippedChanges);
        }

        if ($entries === []) {
            return $trimmedInformation;
        }

        return $trimmedInformation !== ''
            ? rtrim($trimmedInformation) . PHP_EOL . implode(PHP_EOL, $entries)
            : implode(PHP_EOL, $entries);
    }

    protected function hasExistingEnrichmentData(Name $name): bool
    {
        $fields = ['VIAF_id', 'WIKIDATA_id', 'ISNI_id', 'GND_id', 'ORCID_id', 'alternative_names', 'xLink', 'nationality', 'gender', 'birth_year', 'death_year', 'WIKIDATA_image'];

        foreach ($fields as $field) {
            if (trim((string) ($name->$field ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    protected function extractWikidataYear(array $claims, string $property): string
    {
        $time = data_get($claims, $property . '.0.mainsnak.datavalue.value.time');
        if (!is_string($time) || $time === '') {
            return '';
        }
        if (preg_match('/^[+-]?(\d{1,11})-/', $time, $matches) !== 1) {
            return '';
        }
        return ltrim($matches[1], '+');
    }

    protected function buildResult(array $row, string $status, array $identifiers, ?string $source, ?string $note): array
    {
        $row = $this->normalizeRow($row);

        return [
            'name_id' => $row['name_id'],
            'name' => $row['name'],
            'first_name' => $row['first_name'],
            'roles' => $row['roles'] ?? '',
            'work_count' => $row['work_count'] ?? 0,
            'existing_WIKIDATA_id' => $row['WIKIDATA_id'] ?? '',
            'WIKIDATA_id' => $identifiers['WIKIDATA_id'] !== '' ? $identifiers['WIKIDATA_id'] : ($row['WIKIDATA_id'] ?? ''),
            'found_WIKIDATA_id' => $identifiers['found_WIKIDATA_id'] ?? '',
            'ISNI_id' => $identifiers['ISNI_id'] ?? '',
            'GND_id' => $identifiers['GND_id'] ?? '',
            'ORCID_id' => $identifiers['ORCID_id'] ?? '',
            'alternative_names' => $identifiers['alternative_names'] ?? '',
            'xLink' => $identifiers['xLink'] ?? '',
            'nationality' => $identifiers['nationality'] ?? '',
            'gender' => $identifiers['gender'] ?? '',
            'birth_year' => $identifiers['birth_year'] ?? '',
            'death_year' => $identifiers['death_year'] ?? '',
            'WIKIDATA_image' => $identifiers['WIKIDATA_image'] ?? '',
            'viaf_id' => $identifiers['VIAF_id'] ?? '',
            'status' => $status,
            'source' => $source ?? '',
            'note' => $note ?? '',
        ] + ($this->completedViafId !== null ? ['viaf_checked_id'=>$this->completedViafId] : []);
    }

    protected function normalizeRow(array $row): array
    {
        $row['name'] = trim((string) ($row['name'] ?? ''));
        $row['first_name'] = trim((string) ($row['first_name'] ?? ''));
        $row['roles'] = trim((string) ($row['roles'] ?? ''));
        $row['VIAF_id'] = trim((string) ($row['VIAF_id'] ?? ''));
        $row['WIKIDATA_id'] = trim((string) ($row['WIKIDATA_id'] ?? ''));
        $row['ISNI_id'] = trim((string) ($row['ISNI_id'] ?? ''));
        $row['GND_id'] = $this->normalizeGndIdentifier((string) ($row['GND_id'] ?? ''));
        $row['ORCID_id'] = trim((string) ($row['ORCID_id'] ?? ''));
        $row['work_count'] = (int) ($row['work_count'] ?? 0);

        return $row;
    }

    protected function normalizeGndIdentifier(string $value): string
    {
        return GndIdentifier::normalize($value) ?? '';
    }

    protected function rowFromName(Name $name): array
    {
        return [
            'name_id' => $name->id,
            'name' => $name->name ?? '',
            'first_name' => $name->first_name ?? '',
            'roles' => '',
            'work_count' => 0,
            'VIAF_id' => $name->VIAF_id ?? '',
            'WIKIDATA_id' => $name->WIKIDATA_id ?? '',
            'ISNI_id' => $name->ISNI_id ?? '',
            'GND_id' => $name->GND_id ?? '',
            'ORCID_id' => $name->ORCID_id ?? '',
        ];
    }

    protected function normalizeIdentifierForStorage(string $field, string $value, array &$skippedLogEntries): string
    {
        if ($field === 'GND_id' && $value !== '') {
            $normalized = GndIdentifier::normalize($value);
            if ($normalized === null) {
                $skippedLogEntries[] = 'GND_id skipped because identifier is invalid or ambiguous';
                return '';
            }
            $value = $normalized;
        }
        $limit = self::FIELD_LENGTH_LIMITS[$field] ?? null;

        if ($limit === null || $value === '') {
            return $value;
        }

        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        $skippedLogEntries[] = $field . ' skipped because value exceeds ' . $limit . ' characters';

        return '';
    }
}
