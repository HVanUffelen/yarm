<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController;
use Yarm\Yarm\Http\Controllers\SQLRelated\JoinController;
use Yarm\Yarm\Http\Controllers\SQLRelated\SortController;
use Yarm\Yarm\Models\Identifier;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yarm\Yarm\Services\DistinctRefPaginator;
use Yarm\Yarm\Services\SearchFormPreparationService;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Services\ReferenceDataResolver;

class RefListViewController extends Controller
{
    public function __construct()
    {
        $this->middleware(\Yarm\Yarm\Middleware\EnsureOptionalWebLogin::class);
    }
    private static function applyListFilter($query, string $q): void
    {
        $fields = explode(',', config('yarm.filterresults_by', "author,translator,refs.title,refs.container,refs.year,refs.place,refs.publisher"));
        $term = '%' . $q . '%';

        $query->where(function ($query) use ($fields, $term) {
            foreach ($fields as $index => $field) {
                $field = trim($field);

                $apply = function ($clause) use ($query, $index) {
                    if ($index === 0) {
                        $clause($query);
                    } else {
                        $query->orWhere(function ($nested) use ($clause) {
                            $clause($nested);
                        });
                    }
                };

                if ($field === 'author' || $field === 'n2.name') {
                    $apply(function ($nested) use ($term) {
                        $nested->whereExists(function ($exists) use ($term) {
                            $exists->select(DB::raw(1))
                                ->from('name_ref as nr_filter_author')
                                ->join('names as n_filter_author', 'n_filter_author.id', '=', 'nr_filter_author.name_id')
                                ->whereColumn('nr_filter_author.ref_id', 'refs.id')
                                ->where('nr_filter_author.role_id', '=', app(ReferenceDataResolver::class)->roleId('author'))
                                ->where('n_filter_author.name', 'like', $term);
                        });
                    });
                    continue;
                }

                if ($field === 'translator' || $field === 'n11.name') {
                    $apply(function ($nested) use ($term) {
                        $nested->whereExists(function ($exists) use ($term) {
                            $exists->select(DB::raw(1))
                                ->from('name_ref as nr_filter_translator')
                                ->join('names as n_filter_translator', 'n_filter_translator.id', '=', 'nr_filter_translator.name_id')
                                ->whereColumn('nr_filter_translator.ref_id', 'refs.id')
                                ->where('nr_filter_translator.role_id', '=', app(ReferenceDataResolver::class)->roleId('translator'))
                                ->where('n_filter_translator.name', 'like', $term);
                        });
                    });
                    continue;
                }

                $apply(function ($nested) use ($field, $term) {
                    $nested->where($field, 'like', $term);
                });
            }
        });
    }

    /**
     * @param $value
     * @param $query
     * @param $request
     * @return mixed $query
     */
    public static function cFSDBuildWhere($value, $query, $request)
    {
        switch ($value) {
            case 'Own':
                $query->where('refs.user_id', '=', Auth()->user()->id);
                break;
            case 'Groups':

                $query = AddWhereController::restrictSearchOnGroups($request, $query);
                break;
            case 'LastEdited':
                $query->where('refs.updated_at', '<=', Carbon::tomorrow()->toDateTimeString());
                $query->where('refs.updated_at', '>=', Carbon::today()->subMonth()->toDateTimeString());
                break;
            case 'LastPublished':
                $query->where('refs.created_at', '<=', Carbon::tomorrow()->toDateTimeString());
                $query->where('refs.created_at', '>=', Carbon::today()->subMonth()->toDateTimeString());
                break;
            case 'Today':
                $query->where('refs.updated_at', '<=', Carbon::tomorrow()->toDateTimeString());
                $query->where('refs.created_at', '>=', Carbon::today()->toDateTimeString());
                break;
            case 'Last7days':
                $query->where('refs.created_at', '>=', Carbon::now()->subWeek()->toDateTimeString());
                break;
            case 'ThisYear':
                $query->where('refs.created_at', '>=', Carbon::now()->startOfYear()->toDateTimeString());
                break;
            case 'LastYear':
                $query->where('refs.created_at', '>=', Carbon::now()->subYear()->startOfYear()->toDateTimeString());
                $query->where('refs.created_at', '<=', Carbon::now()->subYear()->endOfYear()->toDateTimeString());
                break;
            case 'Denied':
                $query->where('refs.status_id', app(ReferenceDataResolver::class)->statusId('Denied'));
                break;
        }

        if (config('yarm.groups') != true && $value != 'Own'){
            $query->where('refs.user_id', '=', Auth()->user()->id);
        }

        if ($request->ajax()) {
            $q = $request->get('query');
            $q = str_replace(" ", "%", $q);

            if (isset($q) && $q !== '') {
                self::applyListFilter($query, $q);
            }

        }
        return $query;
    }

    /**
     * @param Request $request
     * @param $value
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function citationFetchSelected_data(Request $request, $value)
    {
        //add $value to $request if user want to see All groups
        if ($value == 'Groups')
            $request['show_GroupRecords'] = 'all_groups';

        $paginationValue = PaginationController::getPaginationItemCount();

        $selected = $value;

        $roles = Role::roles();

        $request = SortController::makeSortorderArray($request);

        $query =  JoinController::buildJoints($roles, $request);

        $query = $this->cFSDBuildWhere($value, $query, $request);

        if ($value === 'LastEdited')
            $query->orderBy('refs.updated_at', 'desc');
        else
            $query->orderBy('refs.created_at', 'desc');

        //check user settings
        $user_show_dups = (!auth()->guest() && isset(Auth()->user()->options()->pluck('show_dups')->all()[0]))? (Auth()->user()->options()->pluck('show_dups')->all()[0]):0;
        if($user_show_dups ==1)$query = DupController::CheckHasDupsQuickWithAddSelect($query);

        $query = SortController::addSortCriteria($query, $request, 'ListView', '');

        $data = [];
        $query = app(\Yarm\Yarm\Services\SearchRecordAccess::class)->scopeQuery($query, $request);
        $data['rows'] = DistinctRefPaginator::paginate($query, $paginationValue);
        session(['listViewDataCounter' => $data['rows']->total()]);

        $data['search_info'] = [
            'searched' => "<span class='font-weight-bold'>" . trans('Searched in all references', [], Session::get('userLanguage')) . "</span>",
            'selected' => "<br>" . trans('Selected:', [], Session::get('userLanguage')) . "&nbsp;  </span> '" . trans(ucfirst($selected), [], Session::get('userLanguage')) . "'",
            'criteria' => ''
        ];
        if (Auth()->user() != null) {
            $data['search_info']['bookshelf_counter'] = app(ExtensionRegistry::class)
                ->apply('reading-list.count', 0, Auth()->user());
        }
        return ExportController::reformatBladeExport(view('yarm::ydbviews.citation.citationView_Data', $data)->render());
    }

    /**
     * @param Request $request
     * @param $value
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function showPreSelectedData(Request $request, $value)
    {
        //Check if User has Permissions
        list($access,$path) =\Yarm\Yarm\Http\Controllers\Auth\LoginController::CheckLoginVerification();
        if ($access == false) return redirect($path);

        //add $value to $request if user want to see All groups
        if ($value == 'Groups')
            $request['show_GroupRecords'] = 'all_groups';

        $paginationValue = PaginationController::getPaginationItemCount();

        $selected = $value;

        $roles = Role::roles();

        $request = SortController::makeSortorderArray($request);

        $query =  JoinController::buildJoints($roles, $request);

        $query = $this->cFSDBuildWhere($value, $query, $request);

        if ($value === 'LastEdited')
            $query->orderBy('refs.updated_at', 'desc');
        else
            $query->orderBy('refs.created_at', 'desc');

        //check user settings
        $user_show_dups = (!auth()->guest() && isset(Auth()->user()->options()->pluck('show_dups')->all()[0]))? (Auth()->user()->options()->pluck('show_dups')->all()[0]):0;
        if($user_show_dups ==1)$query = DupController::CheckHasDupsQuickWithAddSelect($query);

        $query = SortController::addSortCriteria($query, $request, 'ListView', '');

        $data = [];
        $query = app(\Yarm\Yarm\Services\SearchRecordAccess::class)->scopeQuery($query, $request);
        $data['rows'] = DistinctRefPaginator::paginate($query, $paginationValue);
        session(['listViewDataCounter' => $data['rows']->total()]);

        $data['search_info'] = [
            'searched' => "<span class='font-weight-bold'>" . trans('Searched in all references', [], Session::get('userLanguage')) . "</span>",
            'selected' => "<br>" . trans('Selected:', [], Session::get('userLanguage')) . "&nbsp;  </span> '" . trans(ucfirst($selected), [], Session::get('userLanguage')) . "'",
            'criteria' => '',
        ];

        if (Auth()->user() != null) {
            $data['search_info']['bookshelf_counter'] = app(ExtensionRegistry::class)
                ->apply('reading-list.count', 0, Auth()->user());
        }

        return ExportController::reformatBladeExport(view('yarm::ydbviews.citation.citationView', $data)->render());
    }

    /**
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    //Todo use the same function for citationFetch_data and citationFetchSearch_data!!!
    public function citationFetch_data(Request $request)
    {
        $idsArray = [];
        $paginationValue = PaginationController::getPaginationItemCount();

        $requestOld = $request->session()->get('searchKeys');

        if (!isset($requestOld['sort1'])) {
            $request = SortController::makeSortorderArray($request);
        }

        if ($request->view == 'visualisations') {
            $dataChart = $request->session()->get('chartData');

            if (isset($dataChart)) {
                if (isset ($request->dataIds) && $request->dataIds !== 'undefined') {
                    $idsArray = array($request->dataIds);
                } else {
                    try {
                        $lastShowDataRequestIndex = count($request->session()->get('searchKeys')['showDataRequest']) - 1;
                        $seriesIndex = $request->session()->get('searchKeys')['showDataRequest'][$lastShowDataRequestIndex]['seriesIndex'];
                        $dataIndex = $request->session()->get('searchKeys')['showDataRequest'][$lastShowDataRequestIndex]['dataIndex'];
                        $idsArray = ($dataChart[$seriesIndex]['ids'][$dataIndex]);
                    } catch (\Throwable $e) {
                        return back()->with('alert-danger', __('Nothing to search on! Please try clicking on a title.'));
                    }
                }
            }
        }

        $pagination = $paginationValue;
        $searchIn = "text";
        $queryLib = SearchController::setQueryLib($request);
        if ($request->ajax()) {
            //look for item in search-window
            $q = $request->get('query');
            $q = str_replace(" ", "%", $q);

            //store 'Search within results' in session
            $request->session()->put('searchWithinRes', $q);

            $roles = Role::roles();

            //buildQuery
            $query =  JoinController::buildJoints($roles, $requestOld);

            //buildWhereClauses
            $query = $this->citationFetchSearch_data_buildWhere($searchIn, $idsArray, $query, $q, $requestOld, $roles, $queryLib);
            //check user settings
            $user_show_dups = (!auth()->guest() && isset(Auth()->user()->options()->pluck('show_dups')->all()[0]))? (Auth()->user()->options()->pluck('show_dups')->all()[0]):0;
            if($user_show_dups ==1)$query = DupController::CheckHasDupsQuickWithAddSelect($query);


            //buildSortCriteria
            $query = SortController::addSortCriteria($query, $requestOld, 'ListView', '');

            if ($request->is('api/*')) {
                $query = app(\Yarm\Yarm\Services\ApiRecordAccess::class)->scope($query);
            }

            //only count by new search
            $data = [];
            //dd($query->paginate($pagination));
            $query = app(\Yarm\Yarm\Services\SearchRecordAccess::class)->scopeQuery($query, $request);
            $data['rows'] = DistinctRefPaginator::paginate($query, $pagination);
            session(['listViewDataCounter' => $data['rows']->total()]);
            return ExportController::reformatBladeExport(view('yarm::ydbviews.citation.citationView_Data', $data)->render());
        }
    }

    /**
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function citationFetchSearch_data(Request $request)
    {
        $idsArray = [];

        $requestOld = $request->session()->get('searchKeys');
        $idsArray = $request->session()->get('esArrayIds');

        if (!is_array($requestOld) || !isset($requestOld['search_in'], $requestOld['field0'], $requestOld['library'])) {
            $data = [];
            $data['rows'] = Ref::where('id', '=', '0')->paginate(PaginationController::getPaginationItemCount());
            session(['listViewDataCounter' => 0]);
            return ExportController::reformatBladeExport(view('yarm::ydbviews.citation.citationView_Data', $data)->render());
        }

        $pagination = SearchFormPreparationService::resolvePaginationValue($requestOld, PaginationController::getPaginationItemCount());
        $searchIn = $requestOld["search_in"];
        if ($requestOld['field0'][0] == 'all_fields')
            $searchIn = 'all_fields';
        $lib = $requestOld['library'];

        $queryLib = SearchController::setQueryLib($requestOld);

        if ($request->ajax()) {
            //look for item in search-window
            $q = $request->get('query');
            $q = str_replace(" ", "%", $q);

            //store 'Search within results' in session
            $request->session()->put('searchWithinRes', $q);

            $roles = Role::roles();

            /* Check if session contains idsArray for an embedded view.
            if ($request->session()->get('hideLayout') == true && Auth()->user()->can('show-only-group-records') == true) {
            $idsArray = $request->session()->get('idsArrayOnlyGroups');
            $searchIn = 'select_ids';
            }*/

            //buildQuery
            $query =  JoinController::buildJoints($roles, $requestOld);

            //buildWhereClauses
            $query = $this->citationFetchSearch_data_buildWhere($searchIn, $idsArray, $query, $q, $requestOld, $roles, $queryLib);
            //buildSortCriteria
            $query = SortController::addSortCriteria($query, $requestOld, 'ListView', '');

            //if only_dups  //pd = possible duplicate
            $only_dups=SearchController::onlyDups($requestOld,$query);
            if ($only_dups!==false) $query = $only_dups;

            $data = [];            //only count by new search
            $query = app(\Yarm\Yarm\Services\SearchRecordAccess::class)->scopeQuery($query, $request);
            $data['rows'] = DistinctRefPaginator::paginate($query, $pagination);
            session(['listViewDataCounter' => $data['rows']->total()]);
            return ExportController::reformatBladeExport(view('yarm::ydbviews.citation.citationView_Data', $data)->render());
        }
    }


    /**
     * @param $searchIn
     * @param $idsArray
     * @param $query
     * @param $q
     * @param $requestOld
     * @param $roles
     * @param $queryLib
     * @return mixed $query
     */

    public static function citationFetchSearch_data_buildWhere($searchIn, $idsArray, $query, $q, $requestOld, $roles, $queryLib)
    {
        $query = AddWhereController::addWhereClauses($requestOld, $idsArray, $query, $searchIn, $queryLib, $roles);

        if ($q != '') {
            self::applyListFilter($query, $q);
        }

        return $query;
    }

    //Todo Unused element??

    /**
     * @param $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function citationViewDetail($id)
    {
        $this->readableReference($id);
        $urls4info = Identifier::prepareDataInfoRecord($id);
        $data = array(
            "links" => $urls4info['Links'],
            "ids" => $urls4info['Identifiers'],
            "onlyYarm" => $urls4info['Files']
        );

        $data = app(ExtensionRegistry::class)->apply('repository.citation-details', $data, $urls4info);

        return view('yarm::ydbviews.citation.citationViewDetail', compact('data'));
    }

    /**
     * @param $id
     * @return array|\Illuminate\Contracts\View\Factory|\Illuminate\View\View|string|string[]
     */
    public function listSecondaryLiterature(Request $request, $ref_id)
    {
        $this->readableReference($ref_id);
        $children = Ref::getChildrenSecondary($ref_id, $request);
        $data['rows'] = $children[0];
        $data['sub_list'] = true;
        $children_pub =count($children[0])>0?view('yarm::ydbviews.citation.citationView_Data', $data)->render():'';
        $showAllKeywords = $request->boolean('show_all_keywords');
        $childrenKeyword = $showAllKeywords
            ? \Yarm\Yarm\Models\Child_parent::getChildrenViaKeywordForRef($ref_id, null, $request)
            : $children[1];
        $childrenKeyword = $childrenKeyword ?? [];
        $data['rows'] = $childrenKeyword;
        $showMoreLink = '';
        if (!$showAllKeywords && count($childrenKeyword) > 9) {
            $ref = Ref::find($ref_id);
            $author = $ref->names()->where(
                'name_ref.role_id',
                '=',
                app(ReferenceDataResolver::class)->roleId('author')
            )->first();
            $lang = $ref->language_target()->first();

            if ($author && $lang) {
                $showMoreUrl = url('/' . strtolower(config('yarm.sys_name')) . '/citationView/secondary_literature/' . $ref_id . '/?show_all_keywords=1');
                $loadingText = e(__('Loading...'));
                $showMoreText = e(__('show more!'));
                $showMoreLink = "<a href='" . $showMoreUrl . "' onclick=\"event.preventDefault(); var content = jQuery(this).closest('.content'); content.css('min-height', '4rem'); content.html('<div class=&quot;d-flex justify-content-center align-items-center w-100&quot; style=&quot;min-height:4rem;&quot;><div class=&quot;spinner-grow text-primary&quot; role=&quot;status&quot;><span class=&quot;sr-only&quot;>{$loadingText}</span></div></div>'); setTimeout(function () { content.load('" . $showMoreUrl . "', function () { content.css('min-height', ''); }); }, 0);\">{$showMoreText}</a>";
            }
        }
        $childrenKeywordHeading = e(__('With author as keyword:'));
        $children_keyword = count($childrenKeyword)>0?"<p class='font-weight-bold'> {$childrenKeywordHeading} </p>"
            .view('yarm::ydbviews.citation.citationView_Data', $data)->render()
            .$showMoreLink:'';
        return ExportController::reformatBladeExport($children_pub.$children_keyword);
    }

    public function listPrimary($ref_id)
    {
        $this->readableReference($ref_id);
        $data['rows'] = $this->visibleRelatedRecords(Ref::getParentsPrimary($ref_id));
        $data['sub_list'] = true;
        return ExportController::reformatBladeExport(view('yarm::ydbviews.citation.citationView_Data', $data)->render());
    }

    public function listTranslations($ref_id)
    {
        $this->readableReference($ref_id);
        $trans = array_map(fn ($rows) => $this->visibleRelatedRecords($rows), Ref::getTranslations($ref_id));
        $data['rows'] = $trans[0];
        $data['sub_list'] = true;
        $translationSourceHeading = e(__('Relay translation source:'));
        $translationTargetHeading = e(__('Source of translation to:'));
        $parent =count($trans[0])>0?"<p class='font-weight-bold'>{$translationSourceHeading} </p>".view('yarm::ydbviews.citation.citationView_Data', $data)->render():'';
        $data['rows'] = $trans[1];
        $children = count($trans[1])>0?"<p class='font-weight-bold'> {$translationTargetHeading} </p>".view('yarm::ydbviews.citation.citationView_Data', $data)->render():'';
        return ExportController::reformatBladeExport($parent.$children);
    }

    public function listAdaptations($ref_id)
    {
        $this->readableReference($ref_id);
        $adapt = array_map(fn ($rows) => $this->visibleRelatedRecords($rows), Ref::getAdaptations($ref_id));
        $data['rows'] = $adapt[0];
        $data['sub_list'] = true;
        $adaptationSourceHeading = e(__('Adaptation source:'));
        $adaptationTargetHeading = e(__('Source of adaptation to:'));
        $parent =count($adapt[0])>0?"<p class='font-weight-bold'>{$adaptationSourceHeading} </p>".view('yarm::ydbviews.citation.citationView_Data', $data)->render():'';
        $data['rows'] = $adapt[1];
        $children = count($adapt[1])>0?"<p class='font-weight-bold'> {$adaptationTargetHeading} </p>".view('yarm::ydbviews.citation.citationView_Data', $data)->render():'';
        return ExportController::reformatBladeExport($parent.$children);
    }

    public function listAnthologies($ref_id)
    {
        $this->readableReference($ref_id);
        $data['rows'] = $this->visibleRelatedRecords(Ref::getChaptersList($ref_id));
        $data['sub_list'] = true;
        return ExportController::reformatBladeExport(view('yarm::ydbviews.citation.citationView_Data', $data)->render());
    }

    private function readableReference($id): Ref
    {
        return app(\Yarm\Yarm\Services\SearchRecordAccess::class)
            ->scopeRecords(Ref::query(), request())->findOrFail($id);
    }

    private function visibleRelatedRecords($records)
    {
        return app(\Yarm\Yarm\Services\SearchRecordAccess::class)->filterRecords($records, request());
    }
}
