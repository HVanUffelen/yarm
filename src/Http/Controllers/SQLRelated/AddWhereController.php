<?php

namespace Yarm\Yarm\Http\Controllers\SQLRelated;

use App\Http\Controllers\Controller;
use App\Models\User;
use Yarm\Yarm\Http\Controllers\KeywordController;
use Yarm\Yarm\Models\Child_parent;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Genre;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Group_user;
use Yarm\Yarm\Models\Keyword;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Models\Statuse;
use Yarm\Yarm\Models\Type;
use Yarm\Yarm\Support\DatabaseCompatibility;
use Yarm\Yarm\Services\ReferenceDataResolver;


class AddWhereController extends Controller
{
    private static function normalizeFieldName($field): ?string
    {
        if (!is_string($field)) {
            return null;
        }

        $field = trim($field);

        if ($field === '') {
            return null;
        }

        return preg_match('/^[A-Za-z0-9_]+$/', $field) === 1 ? $field : null;
    }

    private static function normalizeCriterionOperator($criterium): string
    {
        $operator = strtoupper(trim((string) $criterium));

        return match ($operator) {
            'EQUAL' => '=',
            'NOT EQUAL' => '!=',
            '=', '!=', '<>', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'RLIKE' => $operator,
            default => 'LIKE',
        };
    }

    /**
     * Attaches where clauses to the query
     * @param $request
     * @param $idsArray
     * @param $query
     * @param $searchIn
     * @param $queryLib
     * @param $roles
     * @param $restrictedSearchByParentsChildren
     * @return mixed $query
     */
    public static function addWhereClauses($request, $idsArray, $query, $searchIn, $queryLib, $roles)
    {
        //fill request !isset(field0 and API-search on Group, search for all titles
        if (isset($request['show_GroupRecords']) && (is_numeric($request['show_GroupRecords']) || is_array($request['show_GroupRecords'])) && empty($request['field0'])) {
            $request['field0'] = [0 => 'title'];
            $request['criterium0'] = [0 => 'like'];
            $request['search0'] = [0 => ''];
        }

        //Check if user searched on country
        if (isset($request['field0']) && is_array($request['field0'])) {
            $posCountry = array_search('country', $request['field0']);
            if ($posCountry !== false) {
                $ids4Country = self::addWhereClausesForCountry($request, $posCountry);
            }
        } else
            $posCountry = false;

        //Check if restrictedSearch then add wheres
        if (JoinController::checkIfJoinOnGroupRefNeeded($request))
            $query = self::restrictSearchOnGroups($request, $query);

        //don't show imported data or data updated by importer on Website
        if (!auth()->check() || auth()->user()?->hasRole('Website')) {
            $checkedStatus = app(ReferenceDataResolver::class)->statusId('Checked');
            $checkedStatus === null ? $query->whereRaw('1 = 0') : $query->where('refs.status_id', $checkedStatus);
        } else {
            //toDo create option to hide/show denied (Admin)
            if (!auth()->user()?->isAdmin()) {
                $query->where(function ($query) {
                    $query->whereNull('refs.status_id')
                        ->orWhere('refs.status_id', '!=', app(ReferenceDataResolver::class)->statusId('Denied'));
                });
            }
        }

        if (isset($request['show_own']) && config('yarm.groups') == true) {
            if (isset(Auth()->user()->id))
                $query->where('refs.user_id', '=', Auth()->user()->id);
            else
                $query->where('refs.user_id', '=', '0');
        }
        //with children or parents
        $restrictedSearchByParentsChildren = self::withChildParent($request);

        if ($restrictedSearchByParentsChildren !== false) {
            $query->WhereIn('refs.id', $restrictedSearchByParentsChildren);
        }

        if ($posCountry !== false) {
            $query->WhereIn('refs.id', $ids4Country);
        }

        if (($searchIn == 'text' || $searchIn == 'dataIds' || $searchIn == 'all_fields') and $idsArray !== false) {
            $query = self::makeSubWhere4fullTextSearch($query, $request, $idsArray, $searchIn);
            $query = self::addNumericRefFiltersAfterFullTextSearch($request, $query);

            if ($queryLib === true)
                $query->where('primarytxt', 'true');
            if ($queryLib === false)
                $query->where('primarytxt', 'false');

            // For all_fields with ES ids present, keep ES result-set authoritative.
            // Re-applying metadata all_fields SQL filters here can shrink valid ES hits
            // (e.g. comma-name variants) and create inconsistent counts.

        } elseif (($searchIn == 'refstext') and $idsArray != false) {
            $i = 0;
            //$count = count($_REQUEST['field']);
            $query->where(function ($query) use ($request, $i, $idsArray, $queryLib, $roles) {
                $query->where(function ($query) use ($request, $idsArray, $i, $queryLib, $roles) {
                    $query = self::makeCommonWheres4SearchAndListViewData($request, $roles, $query);

                    if ($queryLib === true)
                        $query->where('primarytxt', 'true');
                    if ($queryLib === false)
                        $query->where('primarytxt', 'false');

                })->orWhere(function ($query) use ($idsArray) {
                    $query->WhereIn('refs.id', $idsArray);
                });
            });
        } else {
            $query = self::makeCommonWheres4SearchAndListViewData($request, $roles, $query);

            if ($queryLib === true)
                $query->where('primarytxt', 'true');
            if ($queryLib === false)
                $query->where('primarytxt', 'false');

        }
        return $query;
    }

    private static function addNumericRefFiltersAfterFullTextSearch($request, $query)
    {
        if (!isset($request['field0']) || !is_array($request['field0'])) {
            return $query;
        }

        foreach ($request['field0'] as $i => $field) {
            $field = self::normalizeFieldName($field);

            if (!in_array($field, ['year', 'year_original_title', 'edition'], true)) {
                continue;
            }

            if (!isset($request['search0'][$i], $request['criterium0'][$i])) {
                continue;
            }

            $search = addslashes(trim((string) $request['search0'][$i]));
            $criterium = self::normalizeCriterionOperator($request['criterium0'][$i]);
            $del = (str_contains(strtoupper($criterium), 'LIKE') and !str_contains(strtoupper($criterium), 'RLIKE')) ? "%" : "";

            $query = self::makeCommonWheres_forNumberOptions($request, $field, $i, $del, $search, $query);
        }

        return $query;
    }

    /** Builds the list of refids with child/parents or both */
    public static function withChildParent($request)
    {
        //Set restrictedSearchByParentsChildren false
        $restrictedSearchByParentsChildren = false;

        //Restrict data according to 'parent_items' or 'child_items'
        if (isset($request['parent_items']) || isset($request['child_items'])) {
            $restrictedSearchByParentsChildren = self::restrictSearchByParentsOrChildren($request);
        }
        return $restrictedSearchByParentsChildren;
    }

    /**
     * Restricts the search result by Parents or Children
     * @param $request
     * @return array
     */
    public
    static function restrictSearchByParentsOrChildren($request)
    {
        $idsArray = [];

        //Check whether parents or children are checked
        if (isset($request['parent_items']) && !isset($request['child_items'])) {
            $idsArrayTr = Child_parent::where('child_tr_id', '!=', 0)->pluck('child_tr_id')->all();
            $idsArrayPub = Child_parent::where('child_pub_id', '!=', 0)->pluck('child_pub_id')->all();
            $idsArrayAd = Child_parent::where('child_adapt_id', '!=', 0)->pluck('child_adapt_id')->all();
            $idsArray = array_merge($idsArrayTr, $idsArrayPub, $idsArrayAd);
        } elseif (isset($request['child_items']) && !isset($request['parent_items'])) {
            $idsArray = Child_parent::all()->pluck('parent_id')->all();
        } elseif (isset($request['parent_items']) && isset($request['child_items'])) {
            $idsArrayPa = Child_parent::all()->pluck('parent_id')->all();
            $idsArrayTr = Child_parent::all()->pluck('child_tr_id')->all();
            $idsArrayPub = Child_parent::all()->pluck('child_pub_id')->all();
            $idsArrayAd = Child_parent::all()->pluck('child_adapt_id')->all();
            $idsArray = array_merge($idsArrayPa, $idsArrayTr, $idsArrayPub, $idsArrayAd);
        }
        return $idsArray;
    }

    public static function restrictSearchOnGroups($request, $query)
    {
        foreach ((array) ($request['field0'] ?? []) as $key => $field) {
            if ($field !== 'selectOngroup') {
                continue;
            }
            $operator = self::normalizeCriterionOperator($request['criterium0'][$key] ?? 'LIKE');
            $negative = in_array($operator, ['!=', '<>', 'NOT LIKE'], true);
            $matchOperator = match ($operator) {
                '!=', '<>' => '=',
                'NOT LIKE' => 'LIKE',
                default => $operator,
            };
            $term = trim((string) ($request['search0'][$key] ?? ''));
            $visibleIds = auth()->user()?->groupsEnabled()->pluck('id')->all() ?? [];
            $matchingIds = Group::whereIn('id', $visibleIds)
                ->where('name', $matchOperator === 'RLIKE' ? 'REGEXP' : $matchOperator,
                    $matchOperator === 'LIKE' ? '%'.$term.'%' : $term)
                ->pluck('id')->all();

            // Exclude whole records, not individual joined rows: a record can
            // belong to both the excluded group and another group.
            $query->whereExists(function ($subQuery) use ($matchingIds) {
                $subQuery->selectRaw('1')->from('group_ref as matched_group')
                    ->whereColumn('matched_group.ref_id', 'refs.id')
                    ->whereIn('matched_group.group_id', $matchingIds);
            }, 'and', $negative);
        }

        if (isset($request['show_GroupRecords']) && ($request['show_GroupRecords'] == 'all_groups')) {
            $groupIds = $request->user()?->groupsEnabled()->pluck('id')->toArray();
        } else
            if (isset($request['show_GroupRecords']) && is_array($request['show_GroupRecords'])) {
                $groupIds = $request['show_GroupRecords'];
            } elseif ((isset($request['show_GroupRecords']) && is_numeric($request['show_GroupRecords']))) {
                $groupIds = [$request['show_GroupRecords']];

            } else if (session('restrict2usergroups') != '') {
                $groupIds = explode(',', session('restrict2usergroups'));
            }

        if (isset($groupIds))
            $query->whereIn('group_ref.group_id', $groupIds);

        return $query;
    }

    /**
     * Attaches common where clauses to the query
     * @param $request
     * @param $roles
     * @param $query
     * @return mixed $query
     */
    public
    static function makeCommonWheres4SearchAndListViewData($request, $roles, $query)
    {
        $i = 0;
        //$r = 2;
        $searchIn = $request['search_in'];

        if (!isset($request['field0']) || !is_array($request['field0'])) {
            return $query;
        }

        foreach ($request['field0'] as $field) {
            $field = self::normalizeFieldName($field);

            if ($field === null) {
                $i++;
                continue;
            }

            if ($field == 'selectOngroup') {
                $i++;
                continue;
            }

            //variables
            if (!isset($request['search0'][$i], $request['criterium0'][$i])) {
                $i++;
                continue;
            }

            $searchValue = trim((string) $request['search0'][$i]);
            $search = addslashes($searchValue);
            $criterium = self::normalizeCriterionOperator($request['criterium0'][$i]);
            $del = (str_contains(strtoupper($criterium), 'LIKE') and !str_contains(strtoupper($criterium), 'RLIKE')) ? "%" : "";

            //Field types with similar working content
            $fields_typ_gen_sta = ['type' => "types", 'genre' => "genres", 'status' => "statusses"];
            $fields_identifier_file = ['identifier' => "identifier.value", 'file' => "file.name", 'fileComment' => 'file.comment'];
            $fields_years_edition = ['year', 'year_original_title', 'edition'];

            if (!in_array($field, $roles)) {
                if ($field == 'language_target' | $field == 'language_source') {
                    //Make list of languages
                    //If user looks for 'unknown
                    if (strtolower($search) == 'unknown') {
                        $column = 'refs.'.$field.'_id';
                        $unknownIds = Language::whereRaw('LOWER(name) = ?', ['unknown'])->pluck('id')->all();
                        if (in_array($criterium, ['!=', '<>', 'NOT LIKE'], true)) {
                            $query->whereNotNull($column)->where($column, '>', 0);
                            if ($unknownIds !== []) $query->whereNotIn($column, $unknownIds);
                        } else {
                            $query->where(function ($query) use ($column, $unknownIds) {
                                $query->whereNull($column)->orWhere($column, '<', 1);
                                if ($unknownIds !== []) $query->orWhereIn($column, $unknownIds);
                            });
                        }
                    } else {
                        $languages = Language::where('name', $criterium, $del . $search . $del)->pluck('id');
                        $query = self::buildSpecialWhereClause($request, $query, $i, $del, $field, $languages);
                    }
                } elseif (array_key_exists($field, $fields_typ_gen_sta)) {

                    //Make list of ...(type,genre or status)
                    ${$fields_typ_gen_sta[$field]} =
                        $field == "type" ?
                            Type::where('name', $criterium, $del . $search . $del)->pluck('id') :
                            ($field == "genre" ?
                                Genre::where('name', $criterium, $del . $search . $del)->pluck('id') :
                                Statuse::where('name', $criterium, $del . $search . $del)->pluck('id'));

                    $query = self::buildSpecialWhereClause($request, $query, $i, $del, $field, ${$fields_typ_gen_sta[$field]});
                } elseif ($field == 'user_email') {
                    abort_unless(auth()->user()?->isAdmin(), 403);
                    //Get user id
                    $userId = User::where('email', $criterium, $del . $search . $del)->pluck('id');

                    //Check first if user is found - restrict on user_id(s)
                    if (count($userId) !== 0 && count($userId) > 0)
                        $query->whereIn('refs.user_id', $userId);
                    else
                        if (count($userId) !== 0)
                            $query->where('refs.user_id', $userId);
                        else
                            $query->where('refs.user_id', 0);
                } elseif (array_key_exists($field, $fields_identifier_file)) {
                    $query->where(function ($query) use ($fields_identifier_file, $field, $criterium, $del, $search) {
                        if ($field == 'file') {
                            if ($criterium == 'NOT LIKE' && strtolower($search) == 'cover') {
                                $refArrayWithCovers = File::Where('comment', 'like', $del . $search . $del)->pluck('ref_id')->toArray();
                                $query->WhereNotIn('refs.id', $refArrayWithCovers);
                            } else {
                                $query->where($fields_identifier_file[$field], $criterium, $del . $search . $del);
                                $query->orWhere($fields_identifier_file['fileComment'], $criterium, $del . $search . $del);
                            }
                        } else {
                            $query->where($fields_identifier_file[$field], $criterium, $del . $search . $del);
                        }
                    });
                } elseif ($field == 'title') {
                    //make only where for title if search is not fullText!! (= already in query!)
                    if ($searchIn != 'text') {
                        //search in subtitle to!
                        $query->where(function ($query) use ($searchValue, $del, $criterium) {
                            $query->Where('refs.title', $criterium, $del . $searchValue . $del);
                            $query->orWhere('refs.subtitle', $criterium, $del . $searchValue . $del);
                        });
                    }
                } elseif (in_array($field, $fields_years_edition)) {
                    /* when it's a number --  the following function will take care of it (between > < <= >= )*/
                    $query = self::makeCommonWheres_forNumberOptions($request, $field, $i, $del, $search, $query);
                } elseif ($field == 'keywords' || $field == 'all_fields') {
                    $keywordIds = [];
                    //find keywordIds in keywords table
                    $keywordIds = Keyword::Where('translation', $criterium, $del . $search . $del)
                        ->orWhere('name', $criterium, $del . $search . $del)
                        ->orwhereIn('name_id', KeywordController::findKeywordInAlternativeNames($search))
                        ->pluck('id')->toArray();
                    if ($field == 'all_fields' && count($keywordIds) > 0) {
                        $keyword = new Keyword();
                        $refArray4Keywords = [];
                        foreach ($keywordIds as $keywordId) {
                            $ids = $keyword->find($keywordId)->refs()->get();
                            foreach ($ids as $id) {
                                $refArray4Keywords[] = $id->id;
                            }
                        }
                        $query->orWhereIn('refs.id', $refArray4Keywords);
                    } else {
                        if (count($keywordIds) > 0) {
                            $query->WhereIn('keywordRefs.keyword_id', $keywordIds);
                        }
                    }
                } elseif ($field == 'country') {
                    $i++;
                    continue;
                } else
                    $query->where('refs.' . $field, $criterium, $del . $search . $del);
            } else {
                $roleId = Role::select('id')->where('name', '=', $field)->first()->id;
                $crit = $criterium;

                //allow to search on name, first_name
                if (strpos($search, ',') != false) {
                    if (strpos($search, ', ') != false)
                        $extra = ', ';
                    else
                        $extra = ',';
                } else {
                    $extra = ' ';
                }

                //search in names
                //$query->whereRaw("n$roleId.name IS NOT NULL AND CONCAT(COALESCE(n$roleId.name,''), '$extra' ,COALESCE(n$roleId.first_name, ''))  $crit ?", ['' . $del . $search . $del . '']);
                $searchOnAdditionalField = false;
                $additionalField = 'none';
                $arrayColumns = ['B' => 'birth_year', 'N' => 'nationality', 'D' => 'death_year', 'G' => 'gender', 'V' => 'VIAF_id', 'W' => 'WIKIDATA_id', 'I' => 'ISNI_id'];
                $searchNew = $search;
                if (str_contains($search, '=')) {
                    [$flag, $searchValue] = array_pad(explode('=', $search, 2), 2, null);

                    if ($searchValue === null) {
                        $searchValue = $search;
                    }

                    $flag = strtoupper(trim($flag));
                    if (array_key_exists($flag, $arrayColumns)) {
                        $searchNew = $searchValue;
                        //check on search Gender...
                        if ($flag == 'G') {
                            if (in_array(strtolower($searchNew), ['male', 'm']))
                                $searchNew = 'b';
                            else if (in_array(strtolower($searchNew), ['female', 'f']))
                                $searchNew = 'a';
                            else if (in_array(strtolower($searchNew), ['other']))
                                $searchNew = 'c';
                            else
                                $searchNew = 'c';

                        }
                        $additionalField = $arrayColumns[$flag];
                        $searchOnAdditionalField = true;
                    } else {
                        $searchNew = $search;
                    }
                }

                //search in names and alternative names!!
                if ($searchOnAdditionalField == false) {
                    $query->whereExists(function ($subQuery) use ($roleId, $extra, $search, $crit, $del) {
                        $subQuery->selectRaw('1')
                            ->from('name_ref as name_ref_role')
                            ->leftJoin('names as names_role', 'names_role.id', '=', 'name_ref_role.name_id')
                            ->whereColumn('name_ref_role.ref_id', 'refs.id')
                            ->where('name_ref_role.role_id', '=', $roleId)
                            ->where(function ($nameQuery) use ($extra, $search, $crit, $del) {
                                $displayName = DatabaseCompatibility::concatenate([
                                    "COALESCE(names_role.name, '')",
                                    '?',
                                    "COALESCE(names_role.first_name, '')",
                                ]);
                                $nameQuery->whereRaw(
                                    "names_role.name IS NOT NULL AND $displayName $crit ?",
                                    [$extra, $del . stripcslashes($search) . $del]
                                )->orWhereRaw(
                                    "names_role.alternative_names IS NOT NULL AND names_role.alternative_names $crit ?",
                                    [$del . $search . $del]
                                );
                            });
                    });
                }
                //restrict on additional fields
                if ($searchOnAdditionalField == true) {
                    $query->whereExists(function ($subQuery) use ($roleId, $additionalField, $crit, $del, $searchNew) {
                        $subQuery->selectRaw('1')
                            ->from('name_ref as name_ref_role')
                            ->leftJoin('names as names_role', 'names_role.id', '=', 'name_ref_role.name_id')
                            ->whereColumn('name_ref_role.ref_id', 'refs.id')
                            ->where('name_ref_role.role_id', '=', $roleId)
                            ->whereRaw(
                                "names_role.$additionalField IS NOT NULL AND names_role.$additionalField $crit ?",
                                [$del . $searchNew . $del]
                            );
                    });
                }

            }
            $i++;
        }
        return $query;
    }

//helper function -- when it's a number -- between > < <= >=
    private
    static function makeCommonWheres_forNumberOptions($request, $field, $i, $del, $search, $query)
    {
        $operations = ['between' => [">=", "<="], 'higher_than' => ">", 'higher_or_equal_to' => ">=", 'lower_than' => "<", 'lower_or_equal_to' => "<="];
        $criterium = strtolower($request['criterium0'][$i]);
        if ($criterium == 'between' && strpos($search, '-') !== false) {
            $searchVs = explode('-', $search);

            if (!isset($searchVs[1]) || trim((string) $searchVs[1]) === '') {
                return $query;
            }

            $query->where('refs.' . $field, $operations['between'][0], $searchVs[0]);
            $query->where('refs.' . $field, $operations['between'][1], $searchVs[1]);
        } elseif (array_key_exists($criterium, $operations)) {
            $query->where('refs.' . $field, $operations[$criterium], $search);
        } else {
            $query->where('refs.' . $field, self::normalizeCriterionOperator($request['criterium0'][$i]), $del . $search . $del);
        }
        return $query;
    }

    /**
     * Attaches special where clauses to the query
     * @param $request
     * @param $query
     * @param $i
     * @param $del
     * @param $field
     * @param $tableList
     * @return mixed $query
     */
    public
    static function buildSpecialWhereClause($request, $query, $i, $del, $field, $tableList)
    {
        $i2 = 0;
        $query->where(function ($query) use ($tableList, $field, $request, $del, $i2) {
            //when tableList == empty then look for id == 0;
            if (count($tableList) == 0) {
                $query->where(function ($query) use ($field) {
                    $query->whereNull('refs.' . $field . '_id')
                        ->orWhere('refs.' . $field . '_id', '<', 1);
                });
            } else {
                foreach ($tableList as $tableItem) {
                    if ($i2 == 0)
                        $query->where('refs.' . $field . '_id', '=', $tableItem);
                    else
                        $query->orWhere('refs.' . $field . '_id', '=', $tableItem);
                    $i2++;
                }
            }

        });

        return $query;
    }

    /**
     * Attaches where claus for search on country to the query
     * @param $request
     * @param $pos
     * @return mixed $idsArray
     */
    private
    static function addWhereClausesForCountry($request, $pos)
    {
        //Check if LIKE is chosen
        $del = ((strtoupper($request['criterium0'][$pos]) == 'LIKE') or (strtoupper($request['criterium0'][$pos]) == 'NOT LIKE')) ? "%" : "";

        //Build idsArray for chosen country
        $idsArray = Ref::select('refs.id')
            ->leftJoin('place_ref', 'place_ref.ref_id', '=', 'refs.id')
            ->leftJoin('places', 'places.id', '=', 'place_ref.place_id')
            ->where('places.country', $request['criterium0'][$pos], $del . $request['search0'][$pos] . $del)
            ->pluck('id')->toArray();

        return $idsArray;
    }

    /**
     * @param $query
     * @param $request
     * @param $idsArray
     * @return mixed
     */
    public
    static function makeSubWhere4fullTextSearch($query, $request, $idsArray, $searchIn)
    {
        if ($searchIn == 'text' || $searchIn == 'dataIds' || $searchIn == 'all_fields')
            $query->WhereIn('refs.id', $idsArray);
        else {
            $query->where(function ($query) use ($request, $idsArray) {
                $query->WhereIn('refs.id', $idsArray);
                $offsetTitle = array_search('title', $request['field0']);
                $del = ((strtoupper($request['criterium0'][$offsetTitle]) == 'LIKE') or (strtoupper($request['criterium0'][$offsetTitle]) == 'NOT LIKE')) ? "%" : "";
                $query->orWhere('refs.title', $request['criterium0'][$offsetTitle], $del . $request['search0'][$offsetTitle] . $del);
            });
        }
        return $query;
    }
}
