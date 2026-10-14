<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Yarm\Yarm\Http\Controllers\DupController;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Http\Controllers\PaginationController;
use Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController;
use Yarm\Yarm\Http\Controllers\SQLRelated\JoinController;
use Yarm\Yarm\Http\Controllers\SQLRelated\SortController;
use Yarm\Yarm\Http\Controllers\ValidationController;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Models\Option;
use Yarm\Yarm\Contracts\SearchIndex;
use Yarm\Yarm\Services\ExtensionRegistry;

class SearchWorkflowService
{
    private function expandWebsiteSimpleSearch(Request $request): void
    {
        if (!$request->user()?->isWebsite()) {
            return;
        }

        if ($request->has('field0')) {
            return;
        }

        $simpleQuery = trim((string) $request->input('simple_query', ''));
        $yearFrom = trim((string) $request->input('simple_year_from', ''));
        $yearTo = trim((string) $request->input('simple_year_to', ''));
        $hasFulltext = (string) $request->input('simple_has_fulltext', '') === '1';

        $fields = [];
        $criteria = [];
        $searches = [];

        if ($simpleQuery !== '') {
            $fields[] = 'all_fields';
            $criteria[] = 'LIKE';
            $searches[] = $simpleQuery;
        }

        if ($yearFrom !== '') {
            $fields[] = 'year';
            $criteria[] = 'higher_or_equal_to';
            $searches[] = $yearFrom;
        }

        if ($yearTo !== '') {
            $fields[] = 'year';
            $criteria[] = 'lower_or_equal_to';
            $searches[] = $yearTo;
        }

        if ($hasFulltext) {
            $fields[] = 'primarytxt';
            $criteria[] = '=';
            $searches[] = 'true';
        }

        if ($fields === []) {
            $fields = ['id'];
            $criteria = ['='];
            $searches = ['0'];
        }

        $request->merge([
            'field0' => $fields,
            'criterium0' => $criteria,
            'search0' => $searches,
            '_website_simple_mode' => 1,
        ]);
    }

    private function resolvePagination(Request $request): int
    {
        return SearchFormPreparationService::resolvePaginationValue(
            $request->all(),
            PaginationController::getPaginationItemCount()
        );
    }

    private function normalizeBooleanFieldCriteria(Request $request): void
    {
        $fields = $request->input('field0');
        $criteria = $request->input('criterium0');

        if (!is_array($fields) || !is_array($criteria)) {
            return;
        }

        foreach ($fields as $index => $field) {
            if ($field === 'literature') {
                $criteria[$index] = '=';
            }
        }

        $request->merge(['criterium0' => $criteria]);
    }

    private function isSimpleExactIdSearch(Request $request): bool
    {
        if (($request['search_in'] ?? null) !== 'refs') {
            return false;
        }

        if (($request['show_GroupRecords'] ?? null) !== 'all') {
            return false;
        }

        if (isset($request['only_dups'], $request['show_own'], $request['parent_items'], $request['child_items'])) {
            return false;
        }

        $fields = $request['field0'] ?? null;
        $criteria = $request['criterium0'] ?? null;
        $searches = $request['search0'] ?? null;

        if (!is_array($fields) || !is_array($criteria) || !is_array($searches)) {
            return false;
        }

        if (count($fields) !== 1 || count($criteria) !== 1 || count($searches) !== 1) {
            return false;
        }

        $criterium = strtoupper((string) $criteria[0]);

        return $fields[0] === 'id'
            && in_array($criterium, ['=', 'EQUAL'], true)
            && ctype_digit((string) $searches[0]);
    }

    private function runSimpleExactIdSearch(Request $request)
    {
        $query = Ref::query()->whereKey((int) $request['search0'][0]);

        if (!auth()->check() || auth()->user()?->hasRole('Website')) {
            $checkedStatus = app(ReferenceDataResolver::class)->statusId('Checked');
            $checkedStatus === null ? $query->whereRaw('1 = 0') : $query->where('status_id', $checkedStatus);
        } elseif (!auth()->user()?->isAdmin()) {
            $query->where(function ($query) {
                $query->whereNull('status_id')
                    ->orWhere('status_id', '!=', app(ReferenceDataResolver::class)->statusId('Denied'));
            });
        }

        if (($request['library'] ?? 'both') === 'primary') {
            $query->where('primarytxt', 'true');
        }

        if (($request['library'] ?? 'both') === 'secondary') {
            $query->where('primarytxt', 'false');
        }

        return $query->paginate($this->resolvePagination($request));
    }

    public function search(Request $request)
    {
        $this->expandWebsiteSimpleSearch($request);
        $this->normalizeBooleanFieldCriteria($request);

        [$isValid, $errorMessages] = ValidationController::validateRequest($request);

        if (isset($request['field0']) and in_array('all_fields', $request['field0'])) {
            $request['search_in'] = 'all_fields';
        }

        if ($isValid == false) {
            $request->session()->put('searchKeys', $request->all());
            return redirect()->action('\Yarm\Yarm\Http\Controllers\SearchController@searchFormRefine', $request)
                ->with('alert-danger', $errorMessages);
        }

        $request->session()->put('searchKeys', $request->all());

        $roles = Role::roles();
        $queryLib = $this->setQueryLib($request);

        $searchIndex = app(SearchIndex::class);

        if ($searchIndex->available()
            && ($request['search_in'] == 'text' or $request['search_in'] == 'refstext' or $request['search_in'] == 'all_fields')) {
            $maxResults = auth()->user()
                ? (int) (Option::where('user_id', auth()->id())->value('max_elastic') ?? 20)
                : 20;
            $query = new SearchIndexQuery(
                (array) $request->input('field0', []),
                (array) $request->input('criterium0', []),
                (array) $request->input('search0', []),
                (string) $request->input('search_in', 'refs'),
                max(1, $maxResults),
            );
            try {
                $idsEsArray = $searchIndex->search($query);
                $request->session()->put('esArrayIds', $idsEsArray);
            } catch (\Throwable $exception) {
                $request->session()->put('searchKeys', $request->all());
                return redirect()->action('\Yarm\Yarm\Http\Controllers\SearchController@searchFormRefine', $request)
                    ->with('alert-danger', $exception->getMessage());
            }

            if ($idsEsArray === [] && $request['search_in'] == 'text') {
                session(['listViewDataCounter' => 0]);
                $data = [];
                $data['rows'] = Ref::where('id', '=', '0')->paginate($this->resolvePagination($request));
                $criteria = $this->buildCriteria($request);
                $data['search_info'] = $this->buildSearchInfo($request, $criteria);
                return ExportController::reformatBladeExport(view('yarm::ydbviews.citation.citationView', $data)->render());
            }
        } else {
            $idsEsArray = false;
        }

        $hasFilters = collect($request->all())
            ->except(['page', 'pagination', '_token'])
            ->filter(fn($v) => $v !== null && $v !== '' && $v !== [])
            ->isNotEmpty();

        if (!$hasFilters) {
            session(['listViewDataCounter' => 0]);
            $data = [];
            $data['rows'] = null;
        } else {
            try {
                $data = [];
                if ($this->isSimpleExactIdSearch($request)) {
                    $data['rows'] = $this->runSimpleExactIdSearch($request);
                } else {
                    $query = JoinController::buildJoints($roles, $request);
                    $query = AddWhereController::addWhereClauses($request, $idsEsArray, $query, $request['search_in'], $queryLib, $roles);

                    $userShowDups = auth()->user()?->showDups() ?? 0;
                    if ($userShowDups == 1) {
                        $query = DupController::CheckHasDupsQuickWithAddSelect($query);
                    }

                    $query = SortController::addSortCriteria($query, $request, 'Search', '');

                    $onlyDups = $this->onlyDups($request, $query);
                    if ($onlyDups !== false) {
                        $query = $onlyDups;
                    }

                    $data['rows'] = DistinctRefPaginator::paginate($query, $this->resolvePagination($request));
                }
                session(['listViewDataCounter' => $data['rows']->total()]);
            } catch (\Throwable $e) {
                report($e);

                $message = config('app.debug')
                    ? 'Search failed: ' . $e->getMessage()
                    : 'Search failed. Please try again or contact an administrator.';

                return back()->with('alert-danger', $message);
            }
        }

        $criteria = $this->buildCriteria($request);
        $data['search_info'] = $this->buildSearchInfo($request, $criteria);

        return ExportController::reformatBladeExport(view('yarm::ydbviews.citation.citationView', $data)->render());
    }

    public function onlyDups($request, $query)
    {
        if (isset($request['only_dups'])) {
            return DupController::scopeToQuickDuplicates($query);
        }
        return false;
    }

    public function buildSearchInfo($request, $criteria)
    {
        $locale = app()->getLocale();
        $searchedInTrans = trans('Searched in:', [], $locale);
        $libraryTrans = trans('Library:', [], $locale);
        $selectedTrans = trans('Selected:', [], $locale);

        if (isset($request['show_own'])) {
            $selectedCriteria[] = trans('Only Own', [], $locale);
        } else if (isset($request['parent_items'])) {
            $selectedCriteria[] = trans('With Parents', [], $locale);
        } else if (isset($request['child_items'])) {
            $selectedCriteria[] = trans('With Children', [], $locale);
        } else {
            $selectedCriteria[] = trans('None', [], $locale);
        }

        $selected = '';
        $i = 1;
        $countCriteria = count($selectedCriteria);

        $librarySelect = $request['library'] == 'primary' ? 'primarytxt' : $request['library'];

        foreach ($selectedCriteria as $sCriterion) {
            $selected .= $sCriterion;
            if ($i < $countCriteria) {
                $selected .= ', ';
            }
            $i++;
        }

        $data['search_info'] = [
            'searched' => "<span class='font-weight-bold'> $searchedInTrans &nbsp; </span> '"
                . trans(ucfirst($request['search_in']), [], $locale)
                . "',&nbsp;  <span class='font-weight-bold'>$libraryTrans &nbsp;  </span> '"
                . trans(ucfirst($librarySelect), [], $locale)
                . "'",
            'selected' => "<br><span class='font-weight-bold'> $selectedTrans &nbsp;  </span> '" . trans(ucfirst($selected), [], $locale) . "'",
            'criteria' => $criteria,
        ];

        if (Auth()->user() != null) {
            $data['search_info']['bookshelf_counter'] = app(ExtensionRegistry::class)
                ->apply('reading-list.count', 0, auth()->user());
        }

        return $data['search_info'];
    }

    public function setQueryLib($request)
    {
        $queryLib = '';

        if ($request['library'] == 'primary') {
            $queryLib = true;
        }
        if ($request['library'] == 'secondary') {
            $queryLib = false;
        }

        return $queryLib;
    }

    public function buildCriteria($request)
    {
        $requestUri = \Request::getRequestUri();
        $locale = app()->getLocale();

        foreach ($request->toArray() as $key => $item) {
            if ((strpos($key, 'field') !== false || strpos($key, 'criterium') !== false || strpos($key, 'search') !== false)
                && $key != "search_in") {
                $reqArray[$key] = $item;
            }
        }

        $requestCounter = count(preg_grep('/^field.*/', array_keys($reqArray ?? [])));

        $criteriaTrans = trans('Criteria:', [], $locale);
        $chartTrans = trans('Chart', [], $locale);
        $criteria = "<span class='font-weight-bold'> $criteriaTrans </span>&nbsp";
        $chartCounter = 1;
        for ($i = 0; $i < $requestCounter; $i++) {
            $crit = 0;

            if (strpos($requestUri, 'visualisations')) {
                $criteria .= "<br><span class='font-weight-bold'>" . $chartTrans . " " . $chartCounter . ": </span>";
            }

            foreach ($reqArray['field' . $i] as $field) {
                $keyword = trim($reqArray['search' . $i][$crit]);
                $keyword = ($keyword == '') ? "''" : $keyword;

                if ($request['search_in'] == 'refstext') {
                    $criteria .= $crit + 1
                        . '.&nbsp;<span class="text-uppercase">'
                        . trans(strip_tags(ucfirst($field)), [], $locale)
                        . ' '
                        . trans(strip_tags(ucfirst('IN')), [], $locale)
                        . ' '
                        . trans(strip_tags(ucfirst($request['search_in'])), [], $locale)
                        . '</span>&nbsp;<span class="font-italic">'
                        . strip_tags($reqArray['criterium' . $i][$crit])
                        . '</span>&nbsp; ' . strip_tags($keyword);
                } else if ($request['search_in'] == 'text') {
                    $criteria .= $crit + 1 . '.&nbsp;<span class="text-uppercase">'
                        . trans(strip_tags('Full Text'), [], $locale)
                        . " ( -> "
                        . trans(strip_tags(ucfirst($field)), [], $locale)
                        . ")"
                        . '</span>&nbsp;<span class="font-italic">' . strip_tags($reqArray['criterium' . $i][$crit]) . '</span>&nbsp; ' . strip_tags($keyword);
                } else {
                    $criteria .= $crit + 1 . '.&nbsp;<span class="text-uppercase">' . trans(strip_tags(ucfirst($field)), [], $locale) . '</span>&nbsp;<span class="font-italic">' . strip_tags($reqArray['criterium' . $i][$crit]) . '</span>&nbsp; ' . strip_tags($keyword);
                }

                if ($crit < count($reqArray['field' . $i]) - 1) {
                    $criteria .= ', ';
                }
                $crit++;
            }
            $chartCounter++;
        }
        return $criteria;
    }
}
