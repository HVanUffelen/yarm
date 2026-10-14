<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Redirect;
use Yarm\Yarm\Services\SearchFormPreparationService;
use Yarm\Yarm\Services\SearchWorkflowService;
use Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController;
use Yarm\Yarm\Http\Controllers\SQLRelated\JoinController;
use Yarm\Yarm\Http\Controllers\SQLRelated\SortController;
use Yarm\Yarm\Models\Genre;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Keyword;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Type;
use Yarm\Yarm\Models\Statuse;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Contracts\SearchIndex;
use DB;


//use App\Http\Controllers\Admin\EagerLoading;


class SearchController extends Controller
{
    private SearchFormPreparationService $searchFormPreparationService;
    private SearchWorkflowService $searchWorkflowService;

    public function __construct(
        SearchFormPreparationService $searchFormPreparationService,
        SearchWorkflowService $searchWorkflowService
    )
    {
        $this->searchFormPreparationService = $searchFormPreparationService;
        $this->searchWorkflowService = $searchWorkflowService;
    }

    private static function makeArrayList() {
        $arrayList4SelectBoxes['genre'] = Genre::listGenres4Selectbox();
        $arrayList4SelectBoxes['keyword'] = Keyword::listKeywords4Selectbox();
        $arrayList4SelectBoxes['language'] = Language::listLanguages4Selectbox();
        $arrayList4SelectBoxes['status'] = Statuse::listStatuses4Selectbox();
        $arrayList4SelectBoxes['type'] = Type::listTypes4Selectbox();
        return $arrayList4SelectBoxes;
    }

    /**
     * Launches the search blade
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function searchForm(Request $request)
    {
        //Check if User has Permissions
        list($access, $path) = \Yarm\Yarm\Http\Controllers\Auth\LoginController::CheckLoginVerification();
        if ($access == false) return redirect($path);


        $paginationValue = PaginationController::getPaginationItemCount();

        $data = $this->searchFormPreparationService->buildSearchFormData($paginationValue);
        if (Session::has('kept_refs_dups_checker')) Session::remove('kept_refs_dups_checker');
        $elasticsearchEnabled = app(SearchIndex::class)->available();
        $data = $this->addDropDownData($data, ($elasticsearchEnabled ? ['all_fields'] : []));

        if ($elasticsearchEnabled && auth()->user()?->isWebsite() && !$request->boolean('advanced')) {
            return view('yarm::ydbviews.search.search_simple')->with($data);
        }

        return view('yarm::ydbviews.search.search')->with($data);
    }

    /**
     * Launches the search blade after user clicks on 'Change search'
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function searchFormRefine(Request $request)
    {
        [$access, $path] = \Yarm\Yarm\Http\Controllers\Auth\LoginController::CheckLoginVerification();
        if (!$access) return redirect($path);

        $paginationValue = PaginationController::getPaginationItemCount();

        $data = $this->searchFormPreparationService->buildSearchFormRefineData($request, $paginationValue);
        if (Session::has('kept_refs_dups_checker')) Session::remove('kept_refs_dups_checker');
        if (Session::has('updated_ref')) Session::remove('updated_ref');
        $elasticsearchEnabled = app(SearchIndex::class)->available();
        $data = $this->addDropDownData($data, ($elasticsearchEnabled ? ['all_fields'] : []));

        $searchKeys = (array) $request->session()->get('searchKeys', []);
        $isWebsiteSimpleMode = $elasticsearchEnabled
            && auth()->user()?->isWebsite()
            && !$request->boolean('advanced')
            && ((int) ($searchKeys['_website_simple_mode'] ?? 0) === 1);

        if ($isWebsiteSimpleMode) {
            $data['simple_defaults'] = [
                'simple_query' => (string) ($searchKeys['simple_query'] ?? ''),
                'simple_year_from' => (string) ($searchKeys['simple_year_from'] ?? ''),
                'simple_year_to' => (string) ($searchKeys['simple_year_to'] ?? ''),
                'simple_has_fulltext' => (string) ($searchKeys['simple_has_fulltext'] ?? ''),
                'library' => (string) ($searchKeys['library'] ?? ($data['library_value'] ?? 'both')),
                'pagination' => (string) ($searchKeys['pagination'] ?? ($data['pagination_value'] ?? $paginationValue)),
            ];
            return view('yarm::ydbviews.search.search_simple')->with($data);
        }

        return view('yarm::ydbviews.search.search')->with($data);
    }

    /**
     *  Builds the data according to the search criteria
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public function search(Request $request)
    {
        [$access, $path] = \Yarm\Yarm\Http\Controllers\Auth\LoginController::CheckLoginVerification();
        if (!$access) return redirect($path);

        return $this->searchWorkflowService->search($request);
    }

    public static function onlyDups($request, $query)
    {
        return app(SearchWorkflowService::class)->onlyDups($request, $query);
    }

    /**
     * Builds the displayed search info
     * @param $request
     * @param $criteria
     * @return array|mixed
     */
    public static function buildSearchInfo($request, $criteria)
    {
        return app(SearchWorkflowService::class)->buildSearchInfo($request, $criteria);
    }

    /**
     * Determines which library to use
     * @param $request
     * @return string
     */
    public static function setQueryLib($request)
    {
        return app(SearchWorkflowService::class)->setQueryLib($request);
    }

    /**
     * Builds the search criteria
     * @param $request
     * @return string
     */
    public static function buildCriteria($request)
    {
        return app(SearchWorkflowService::class)->buildCriteria($request);
    }

    /*public static function makeQuery4Groups($groupId, $userIds, $query)
    {
        $refIds = Group_ref::where('group_id', '=', $groupId)
            //->where('show', '=', 'yes')
            ->pluck('ref_id')->toArray();
        $query->where(function ($query) use ($userIds, $refIds) {
            $query->WhereIn('refs.user_id', $userIds);
            if (isset($refIds) && count($refIds) > 0)
                $query->orWhereIn('refs.id', $refIds);
        });
        return $query;
    }*/


    /**
     * @param $arr
     * @param $key
     * @return array
     */
    private static function moveToFirstPosition($arr, $key)
    {
        //move to first in array
        $item = $arr[$key];
        unset($arr[$key]);
        return [$key => $item] + $arr;
    }

    /**
     * Builds the options for dropdown's
     * @param $data
     * @return mixed $data
     */
    public
    static function addDropDownData($data, $extraSearchFields = [])
    {
        $locale = app()->getLocale();
        $arrayRoles = Role::orderBy('name')->pluck('name')->toArray();
        foreach ($arrayRoles as $Role) {
            $data['fields'][$Role] = trans(ucfirst($Role), [], $locale);
        };
        //Define searchKeys for Search
        $furtherSearchFields = ['container', 'corporate', 'country', 'edition', 'genre', 'id', 'keywords',
            'language_source', 'language_target', 'literature', 'place', 'primarytxt', 'publisher',
            'title', 'orig_title', 'type', 'series_title', 'year', 'year_original_title', 'location', 'source_library',
            'signature', 'notes'];
        if (is_array($extraSearchFields) && count($extraSearchFields) > 0) $furtherSearchFields = array_merge($furtherSearchFields, $extraSearchFields);

        foreach ($furtherSearchFields as $Field) {
            //Todo maybe we should use two fields in the future?
            if ($Field == 'title') {
                if (app(SearchIndex::class)->available())
                    $FieldTrans = 'Title/Text';
                else
                    $FieldTrans = 'Title';
            } elseif ($Field == 'primarytxt')
                $FieldTrans = 'Primary';
            else
                $FieldTrans = $Field;

            $data['fields'][$Field] = trans(ucfirst($FieldTrans), [], $locale);
        };

        //add fields not showed on website!
        if (Auth()->user() && !auth()->user()?->isWebsite()) {
            $data['fields']['file'] = trans('File', [], $locale);
            $data['fields']['selectOngroup'] = trans('Group', [], $locale);
            $data['fields']['identifier'] = trans('Identifier', [], $locale);
            $data['fields']['status'] = trans('Status', [], $locale);
            $data['fields']['user_email'] = trans('User email', [], $locale);
        }
        asort($data['fields']);
        if (array_key_exists('all_fields', $data['fields'])) $data['fields'] = self::moveToFirstPosition($data['fields'], 'all_fields');

        $data['criteria'] = [
            'LIKE' => trans('contains', [], $locale),
            'NOT LIKE' => trans('not contains', [], $locale),
            '=' => trans('is equal to', [], $locale),
            '!=' => trans('is not equal to', [], $locale),
            'RLIKE' => trans('REGEX', [], $locale),
        ];

        $data['criteria_with_between_and_more'] = [
            'LIKE' => trans('contains', [], $locale),
            'NOT LIKE' => trans('not contains', [], $locale),
            '=' => trans('is equal to', [], $locale),
            '!=' => trans('is not equal to', [], $locale),
            'RLIKE' => trans('REGEX', [], $locale),
            'BETWEEN' => trans('between', [], $locale),
            'higher_than' => trans('is higher than', [], $locale),
            'higher_or_equal_to' => trans('higher or equal to', [], $locale),
            'lower_than' => trans('is lower than', [], $locale),
            'lower_or_equal_to' => trans('lower or equal to', [], $locale),
        ];

        $data['owner'] = [
            'all' => trans('All refs', [], $locale),
            'myrefs' => trans('Only my refs', [], $locale),
            'mygroup' => trans('Only refs from my group(s)', [], $locale)
        ];

        $data['search_in'] = [
            'refs' => trans('Metadata', [], $locale),
            'text' => trans('Full text', [], $locale),
            'refstext' => trans('Metadata and Fulltext', [], $locale)
        ];

        if (!app(SearchIndex::class)->available()) {
            unset($data['search_in']['text']);
            unset($data['search_in']['refstext']);
        }


        $data['pagination'] = [
            '5' => '5',
            '10' => '10',
            '20' => '20',
            '50' => '50',
            '100' => '100',
            '250' => '250',
            '500' => '500',
            '1000' => '1000',
        ];

        //Todo enable 'List' if necessary
        $data['showas'] = [
            //'list' => 'List',
            'bibliography' => trans('Bibliography', [], $locale)
        ];

        $arrayRefFields = ['container', 'edition', 'place', 'publisher', 'title', 'orig_title', 'year', 'year_original_title'];
        $arraySortCrits = array_merge($arrayRefFields, $arrayRoles);

        foreach ($arraySortCrits as $SortCrit) {
            $data['sortcrits'][$SortCrit] = trans(ucfirst($SortCrit), [], $locale);
        }
        asort($data['sortcrits']);

        //Todo lang - add Persons!!
        /*$data['sortcrits'] = [
            'author' => trans('Author', [], $locale),
            'translator' => trans('Translator', [], $locale),
            'container' => trans('Container', [], $locale),
            'edition' => trans('Edition', [], $locale),
            'title' => trans('Title', [], $locale),
            'year' => trans('Year', [], $locale)
        ];*/

        $data['library'] = [
            'both' => trans('All libraries', [], $locale),
            'primary' => trans('Translations and adaptations', [], $locale),
            'secondary' => trans('Reception documents', [], $locale)
        ];

        //If user is logged in
        if (Auth()->user() !== null) {
            $data['show_GroupRecords']['all'] = trans('All', [], $locale);
            //if (Auth()->user()->roles()->first()['role'] === 'Admin')
            $data['show_GroupRecords']['all_groups'] = trans('All groups', [], $locale);
            //Add user groups to show_GroupRecords list
            $data['show_GroupRecords'] = SearchController::addUserGroupsToShowRecordsList($data);
        }

        return $data;
    }

    private
    static function addUserGroupsToShowRecordsList($data)
    {
        $groups = Auth()->user()?->groupsEnabled();
        if (isset($groups)){
            foreach ($groups as $group) {
                $data['show_GroupRecords'][$group->id] = $group->name;
            }
        }
        asort($data['show_GroupRecords']);
        return $data['show_GroupRecords'];
    }


}
