<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;

use Yarm\Yarm\Models\Child_parent;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Identifier;
use Yarm\Yarm\Models\Ref;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use DB;
use Yarm\Yarm\Services\DupMergeWorkflowService;
use Yarm\Yarm\Services\DupPreparationService;
use Yarm\Yarm\Services\DupRelationSyncService;
use Yarm\Yarm\Services\DupRequestSyncService;
use Yarm\Yarm\Support\DatabaseCompatibility;

class DupController extends Controller
{
    private static function prepareDeepDupContext($ref): array
    {
        if (!empty($ref->no_dups)) {
            $ref->no_dups = str_replace(';', '; ', $ref->no_dups);
            $noDups = explode('; ', $ref->no_dups);
        } else {
            $noDups = [];
        }

        $exclude = ['Sonnet', 'Gedicht', 'Hochzeit-Gedichte', 'Geburt-Gedichte', 'Gedichten'];
        $title = explode('. ', $ref->title, 2);
        if (strlen($title[0]) <= 4 && !empty($title[1])) {
            $title[0] = explode('. ', $title[1], 2)[0];
            $title[1] = explode('. ', $ref->title, 2)[1];
            if (in_array($title[0], $exclude) || empty($title[0])) {
                if (!empty($title[1])) {
                    $title[0] = $title[1];
                }
            }
        } else {
            if (in_array($title[0], $exclude) || empty($title[0])) {
                if (!empty($title[1])) {
                    $title[0] = $title[1];
                }
            }
        }

        $year = strval($ref->year) == 's.a.' ? 0 : $ref->year;
        $container = !empty($ref->container) ? explode(' ', $ref->container, 1) : [];
        $publisher = [];
        if (!empty($ref->publisher)) {
            $publisher = explode(' ', $ref->publisher, 2);
            if (!isset($publisher[1])) {
                $publisher[0] = str_replace('Verlag', '', $publisher[0]);
            }
        }

        return [$noDups, $title, $year, $container, $publisher];
    }

    public static function hasAdvancedDuplicate($ref): bool
    {
        [$noDups, $title, $year, $container, $publisher] = self::prepareDeepDupContext($ref);
        $del = '%';

        $query = Ref::where('year', '=', $year)
            ->where('id', '!=', $ref->id);

        if (!empty($noDups)) {
            $query->whereNotIn('id', $noDups);
        }

        if (!empty($ref->container)) {
            $query->where('container', 'like', $del . $container[0] . $del);
        }

        if (!empty($publisher[0])) {
            $query->where('publisher', 'like', $del . $publisher[0] . $del);
        }

        $query->where('title', 'like', $del . $title[0] . $del);

        if (!empty($ref->edition)) {
            if ($ref->edition == 1) {
                $query->where(function ($query) use ($ref) {
                    $query->where('edition', '=', $ref->edition);
                    $query->orWhere('edition', '=', '');
                    $query->orWhereNull('edition');
                });
            } else {
                $query->where('edition', '=', $ref->edition);
            }
        } else {
            $query->where(function ($query) {
                $query->where('edition', '=', '');
                $query->orWhere('edition', '=', 1);
                $query->orWhereNull('edition');
            });
        }

        return $query->exists();
    }

    public function __construct()
    {
        //only use middleware('auth') if user can login (not on Website) -- ToDo check URL?
        $this->middleware('auth');

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function edit($ids, Request $request)
    {
        [$ref_ids, $current_page] = explode('&', $ids);

        //Check if User has Permissions
        list($access,$path) =\Yarm\Yarm\Http\Controllers\Auth\LoginController::CheckLoginVerification();
        if ($access == false) return redirect($path);

        //set request params if available
        [$redirect['redirect'], $redirect['pageUrl'], $redirect['page']] = app(DupPreparationService::class)->setRequestValues($request);
        $redirect['pageUrl'] = (url()->previous() . '&page=' . ($current_page ?? 1));

        //set refs
        $refs = app(DupPreparationService::class)->setRefValues($ref_ids);
        //return if error
        if (!is_array($refs) || count($refs) != 2) return $refs;

        [$ref1, $ref2] = $refs;
        //check permissions
        abort_if(!RefController::checkIfUserHasPermissionForID($ref1, 'edit-ref', 'edit-only-own-ref', 'edit-only-group-ref'), 403);
        abort_if(!RefController::checkIfUserHasPermissionForID($ref2, 'edit-ref', 'edit-only-own-ref', 'edit-only-group-ref'), 403);

        [$data1, $data2] = app(DupPreparationService::class)->buildEditData($ref1, $ref2, $redirect);

        return view('yarm::ydbviews.dup_checker.edit_dups')->with('data',
            [RefController::addDropDownData($data1, $ref1->id),
                RefController::addDropDownData($data2, $ref2->id), true, app(DupPreparationService::class)->identicalRefs($ref1, $ref2)]);

    }

    private function identicalRefs($ref1, $ref2)
    {
        return app(DupPreparationService::class)->identicalRefs($ref1, $ref2);
    }

    private function setRequestValues(Request $request)
    {
        return app(DupPreparationService::class)->setRequestValues($request);
    }

    private function setRefValues($ids)
    {
        return app(DupPreparationService::class)->setRefValues($ids);
    }

    private function syncWithOtherRef($ref, $ref2_id)
    {
        return app(DupRelationSyncService::class)->syncWithOtherRef($ref, $ref2_id);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param $id
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update($id, Request $request)
    {
        try {
            return app(DupMergeWorkflowService::class)->update(
                $id,
                $request,
                fn ($incomingRequest, $incomingId) => RefController::findOrCreateRef($incomingRequest, $incomingId),
                fn ($ref) => RefController::checkIfUserHasPermissionForID($ref, 'update-ref', 'update-only-own-ref', 'update-only-group-ref'),
                fn ($incomingRequest, $refId, $ref2Id, $saveBoth) => $this->syncGroupIDsInRequest($incomingRequest, $refId, $ref2Id, $saveBoth),
                fn ($incomingRequest, $refId, $ref2Id, $saveBoth) => $this->syncKeywordIDsInRequest($incomingRequest, $refId, $ref2Id, $saveBoth),
                fn ($incomingRequest, $ref) => RefController::getAndSaveRef($incomingRequest, $ref),
                fn ($incomingRequest, $ref, $incomingId, $dupChecker) => RefController::savePartsOfRef($incomingRequest, $ref, $incomingId, $dupChecker),
                fn ($ref) => RefController::storeDataToGroup($ref),
                fn ($newIds) => RefController::removeUnusedNames($newIds),
                fn ($ref, $ref2Id) => $this->syncWithOtherRef($ref, $ref2Id),
                fn ($refId, $dupChecker) => RefController::destroy($refId, $dupChecker)
            );
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage());
        }
    }


    private function syncParentWithOtherRef($ref_id, $ref2_id)
    {
        return app(DupRelationSyncService::class)->syncParentWithOtherRef($ref_id, $ref2_id);
    }

    private function ChildTrWithOtherRef($ref_id, $ref2_id)
    {
        return app(DupRelationSyncService::class)->childTrWithOtherRef($ref_id, $ref2_id);
    }

    private function ChildPubWithOtherRef($ref_id, $ref2_id)
    {
        return app(DupRelationSyncService::class)->childPubWithOtherRef($ref_id, $ref2_id);
    }

    private function ChildAdaptWithOtherRef($ref_id, $ref2_id)
    {
        return app(DupRelationSyncService::class)->childAdaptWithOtherRef($ref_id, $ref2_id);
    }

    private function syncIdentifiersWithOtherRef($ref_id, $ref2_id)
    {
        return app(DupRelationSyncService::class)->syncIdentifiersWithOtherRef($ref_id, $ref2_id);
    }

    private function syncFilesWithOtherRef($ref_id, $ref2_id)
    {
        return app(DupRelationSyncService::class)->syncFilesWithOtherRef($ref_id, $ref2_id);
    }

    private function syncGroupIDsInRequest($request, $ref_id, $ref2_id, $save_both = false)
    {
        return app(DupRequestSyncService::class)->syncGroupIDsInRequest($request, $ref_id, $ref2_id, $save_both);
    }
    private function syncKeywordIDsInRequest($request, $ref_id, $ref2_id, $save_both = false)
    {
        return app(DupRequestSyncService::class)->syncKeywordIDsInRequest($request, $ref_id, $ref2_id, $save_both);
    }

    public function showSearchForm(Request $request)
    {
        //Check if User has Permissions
        list($access,$path) =\Yarm\Yarm\Http\Controllers\Auth\LoginController::CheckLoginVerification();
        if ($access == false) return redirect($path);

        $paginationValue = PaginationController::getPaginationItemCount();

        if (Auth()->user())
            $sortOrderArray = Auth()->user()->sortItems();
        else {
            $sortOrderArray = explode(',', config('yarm.standard_sort_order', "author,title,container,year,edition"));
            if ($sortOrderArray == null && $sortOrderArray[0] == '')
                $sortOrderArray = explode(',', "author,title,container,year,edition");
        }


        $data = [
            'show_grouprecords_value' => 'all',
            'show_own' => 'false',
            'parent_items' => 'false',
            'child_items' => 'false',
            'search_in_value' => 'refs',
            'owner_value' => 'all',
            'library_value' => 'both',
            'showas_value' => 'bibliography',
            'pagination_value' => $paginationValue,
            'sort1_value' => $sortOrderArray[0],
            'sort2_value' => $sortOrderArray[1],
            'sort3_value' => $sortOrderArray[2],
            'sort4_value' => $sortOrderArray[3],
            'sort5_value' => $sortOrderArray[4],
            'desc1_value' => false,
            'desc2_value' => false,
            'desc3_value' => false,
            'desc4_value' => false,
            'desc5_value' => false,
            'search_form_title' => 'Search for duplicate checker',
            'selector' => [
                '0' => [
                    'field_value' => 'title',
                    'criterium_value' => 'like',
                    'search_value' => '',
                ]
            ],
            'submit_action' => 'DupController@show',
            'search_type' => 'dupSearch'
        ];

        return view('yarm:ydbviews.dup_checker.search_dup_checker')->with(SearchController::addDropDownData($data));
    }

    private function getLink()
    {
        $url = Session::get('UrlForAfterDups');
        Session::forget('UrlForAfterDups');

        return $url;
    }

    public static function CheckHasDupsDeepOnCitationView($ref)
    {
        $del = "%";
        [$noDups, $title, $year, $container, $publisher] = self::prepareDeepDupContext($ref);
        $dups = [];

        //Query

        $query = REF::where('year', '=', $year);
        //language target
        //if (!empty($ref->language_target_id))
        //    $query->where('language_target_id', '=', $ref->language_target_id);
        //container
        if (!empty($ref->container)) {
            $query->where('container', 'like', $del . $container[0] . $del);
        }
        //publisher
        if (!empty($publisher[0]))
            $query->where('publisher', 'like', $del . $publisher[0] . $del);
        //Title
        $query->where('title', 'like', $del . $title[0] . $del);

        //make query for edition

        if (!empty($ref->edition)) {
            if ($ref->edition == 1) {
                $query->where(function ($query) use ($ref) {
                    $query->where('edition', '=', $ref->edition);
                    $query->orWhere('edition', '=', '');
                    $query->orWhereNull('edition');
                });
            } else {
                $query->where('edition', '=', $ref->edition);
            }
        } else {
            $query->where(function ($query) use ($ref) {
                $query->where('edition', '=', '');
                $query->orWhere('edition', '=', 1);
                $query->orWhereNull('edition');
            });
        }

        $result = $query->get();
        //check if $dups in $noDups
        foreach ($result as $res) {
            if ($res->id != $ref->id && !in_array($res->id, $noDups))
                $dups[] = $res->id;
        }
        //if $dups return list...
        if (!empty($dups))
            return $dups;
        else
            return [];
    }

    public static function CheckHasDupsQuickWithAddSelect($query)
    {
        $query->addSelect(['dupIds' => function ($query) {
            $query->select(DB::raw('group_concat(id)'));
            $query->from('refs as refDups');
            $query->whereColumn('refDups.id', '!=', 'refs.id');
            $query->whereColumn('refDups.type_id', '=', 'refs.type_id');
            $query->whereColumn('refDups.language_target_id', '=', 'refs.language_target_id');
            $query->whereColumn('refDups.title', '=', 'refs.title');
            $query->whereColumn('refDups.year', '=', 'refs.year');
            $query->whereRaw("COALESCE(refDups.container, '') = COALESCE(refs.container, '')");
        }]);
        return $query;
    }

    public static function scopeToQuickDuplicates($query)
    {
        return $query->whereExists(function ($subQuery) {
            $normalizedNoDups = "REPLACE(COALESCE(refs.no_dups, ''), ' ', '')";
            $delimitedNoDups = DatabaseCompatibility::concatenate(["';'", $normalizedNoDups, "';'"]);
            $duplicatePattern = DatabaseCompatibility::concatenate(["'%;'", 'refDups.id', "';%'"]);

            $subQuery->select(DB::raw('1'))
                ->from('refs as refDups')
                ->whereColumn('refDups.id', '!=', 'refs.id')
                ->whereColumn('refDups.type_id', '=', 'refs.type_id')
                ->whereColumn('refDups.language_target_id', '=', 'refs.language_target_id')
                ->whereColumn('refDups.title', '=', 'refs.title')
                ->whereColumn('refDups.year', '=', 'refs.year')
                ->whereRaw("COALESCE(refDups.container, '') = COALESCE(refs.container, '')")
                ->where(function ($editionQuery) {
                    $editionQuery
                        ->where(function ($q) {
                            $q->where(function ($currentEdition) {
                                $currentEdition->whereNull('refs.edition')
                                    ->orWhere('refs.edition', '')
                                    ->orWhere('refs.edition', 1);
                            })->where(function ($dupEdition) {
                                $dupEdition->whereNull('refDups.edition')
                                    ->orWhere('refDups.edition', '')
                                    ->orWhere('refDups.edition', 1);
                            });
                        })
                        ->orWhereColumn('refDups.edition', 'refs.edition');
                })
                ->whereRaw("($normalizedNoDups = '' OR $delimitedNoDups NOT LIKE $duplicatePattern)");
        });
    }

}
