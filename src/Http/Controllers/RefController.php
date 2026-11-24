<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Redirect;
use Yarm\Yarm\Services\RefFormPreparationService;
use Yarm\Yarm\Services\RefRelationPersistenceService;
use Yarm\Yarm\Services\RefSaveWorkflowService;
use Yarm\Yarm\Services\RefWritePreparationService;
use Yarm\Yarm\Services\ReferenceDetailViewRegistry;
use Yarm\Yarm\Services\ReferenceLifecycle;
use Yarm\Yarm\Services\PlaceSelectionResolver;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Group_ref;
use Yarm\Yarm\Models\Group_user;
use Yarm\Yarm\Models\Keyword;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Name_ref;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Place_ref;
use Yarm\Yarm\Models\PlaceRefs2GeoPlaces;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Models\Type;
use Yarm\Yarm\Contracts\SearchIndex;

class RefController extends Controller
{
    private RefFormPreparationService $refFormPreparationService;
    private RefSaveWorkflowService $refSaveWorkflowService;
    private RefWritePreparationService $refWritePreparationService;

    /**
     * RefController constructor.
     */
    public function __construct(
        RefFormPreparationService $refFormPreparationService,
        RefSaveWorkflowService $refSaveWorkflowService,
        RefWritePreparationService $refWritePreparationService
    )
    {
        $this->refFormPreparationService = $refFormPreparationService;
        $this->refSaveWorkflowService = $refSaveWorkflowService;
        $this->refWritePreparationService = $refWritePreparationService;
        $this->middleware('can:create-ref')->only('create');
        $this->middleware('auth')->only('store');
        $this->middleware('auth')->only('createNewName', 'updateName');
        $this->middleware(\Yarm\Yarm\Middleware\EnsureOptionalWebLogin::class)->only('getNamesData');
        //$this->middleware('can:update-ref')->only('update');
        //$this->middleware('can:delete-ref')->only('delete');
    }

    /**
     * @param $data
     * @param $id
     * @param null $message
     * @param string $refNum
     * @return mixed $data
     */
    public static function addDropDownData($data, $id, $message = '')
    {
        return app(RefFormPreparationService::class)->addDropDownData($data, $message);
    }

    /**
     * @param $request
     * @param $id
     */
    public static function addNamesAndUpdateName_Ref($request, $id)
    {
        app(RefWritePreparationService::class)->addNamesAndUpdateNameRef($request, $id);
    }

    /**
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public
    function create()
    {
        $data = $this->refFormPreparationService->buildCreateData();
        return view('yarm::ydbviews.add_edit.add')->with(self::addDropDownData($data, null));
    }

    private
    static function updatePlacerefs2geoplaces($place, $geoPlaceId)
    {
        $geoPlace = Place::where('name', '=', $place)->first();
        if (!$geoPlace) {
            $inPlaceRefs2GeoPlace = Placerefs2geoplaces::where('placeOriginal', '=', $place)->first();
            if (!$inPlaceRefs2GeoPlace) {
                $newPlaceOriginal = new PlaceRefs2GeoPlaces;
                $newPlaceOriginal->placeOriginal = $place;
                $newPlaceOriginal->placeEnglish = Place::where('id', '=', $geoPlaceId)->first()->name;
                $newPlaceOriginal->save();
            }
        }
    }

    public
    static function look4GeoPlace($place)
    {
        return app(PlaceSelectionResolver::class)->resolve($place);
    }


    /**
     * @param $request
     * @param $ref
     */
    public
    static function checkIfPlaceCanBeReused($request, $ref)
    {
        $geoPlace = (isset($request->geo_place)) ? $request->geo_place : null;
        $geoPlaceOriginal = (isset($request->geo_place_original_title)) ? $request->geo_place_original_title : null;
        $place = (isset($request->place)) ? ImportController::reducePlaces($request->place) : null;
        $place_original_title = (isset($request->place_original_title)) ? ImportController::reducePlaces($request->place_original_title) : null;

        //update table placesrefs2geoplaces for place and placeOriginal
        if ($place && $geoPlace) {
            self::updatePlacerefs2geoplaces($place, $geoPlace);
        }
        if ($place_original_title && $geoPlaceOriginal) {
            self::updatePlacerefs2geoplaces($place_original_title, $geoPlaceOriginal);
        }

        //update table place_ref for place
        if ($place && !$geoPlace) {
            $geoPlace = self::look4GeoPlace($place);
            if (isset($geoPlace)) {
                $found = Place_ref::where('ref_id', '=', $ref->id)->first();
                if (isset($found)) {
                    $found->place_id = $geoPlace->id;
                    $found->save();
                } else {
                    $ref->places()->attach($geoPlace->id);
                }
            }

        }

        //update table place_ref for place
        if ($place_original_title && !$geoPlaceOriginal) {
            $geoPlace = self::look4GeoPlace($place_original_title);
            if (isset($geoPlace)) {
                $found = Place_ref::where('ref_id', '=', $ref->id)->first();
                if (isset($found)) {
                    $found->place_original_id = $geoPlace->id;
                    $found->save();
                } else {
                    $newPlaceRef = new Place_ref();
                    $newPlaceRef->ref_id = $ref->id;
                    $newPlaceRef->place_original_id = $geoPlace->id;
                    $newPlaceRef->save();
                }
            }
        }
    }

    /**
     * @param $ref
     * @param $perm1 (permission 1)
     * @param $perm2 (permission 2)
     * @return bool
     */
    public
    static function checkIfUserHasPermissionForID($ref, $perm1, $perm2, $perm3)
    {
        if (!Auth()->user())
            return false;

        if (Auth()->user()->can($perm1))
            if ($ref->user_id == Auth()->user()->id
                || auth()->user()?->isAdmin()
                || auth()->user()?->hasRole('Editor (all records)')
                || auth()->user()?->hasRole('Author/Editor (all records)'))
                return true;
            else
                return false;

        if (Auth()->user()->can($perm2) || Auth()->user()->can($perm3)) {
            if (Auth()->user()->can($perm2)) {
                if ($ref['user_id'] != Auth()->user()->id)
                    return false;
                else
                    return true;
            } else if (Auth()->user()->can($perm3)) {
                if (!$ref['user_id'] == 0) {//ok if ref_user id in UserIdsInGroups
                    $groupIds = Group_user::groupIds()->toArray();
                    $inGroupRef = Group_ref::where('ref_id', '=', $ref['id'])->pluck('group_id');
                    //don't allow users with the same groups to edit/update/delete refs not marked with group in group_refs
                    if ($groupIds != 0 && $inGroupRef !== null) {
                        //group ( = $inGroupRef) has to be one of the groups of the user
                        if (array_search($ref->user_id, Group_user::userIdsInGroups($groupIds)) !== false) {
                            foreach ($inGroupRef as $group) {
                                if (array_search($group, $groupIds) !== false) {
                                    return true;
                                }
                            }
                            if ($ref->user_id == Auth()->user()->id)
                                return true;
                            else
                                return false;
                        } else
                            return false;
                    } else
                        if ($ref->user_id == Auth()->user()->id)
                            return true;
                        else
                            return false; //user has 'edit-only-group-ref', but no group = associated! and user_id != user()->id
                }
            } else
                return false;
        }
    }

    public
    static function checkIfUserCanDeleteRefWithGroup($data)
    {
        //allow admin to delete all refs!!
        if (auth()->user()?->isAdmin()) {
            return true;
        } else {
            $refId = $data->id;
            $groups = Group_ref::where('ref_id', '=', $refId)->pluck('group_id')->toArray();
            if (isset($groups) && count($groups) > 0) {
                $userGroups = Group_user::where('user_id', '=', Auth()->user()->id)->pluck('group_id')->toArray();
                if (isset($userGroups)) {
                    foreach ($groups as $group) {
                        if (!in_array($group, $userGroups))
                            return false;
                    }
                } else
                    return false;
            } else {
                if (Auth()->user()->id === $data->user_id)
                    return true;
                else
                    return false;
            }
            return true;
        }
    }

    /**
     * @param $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public
    static function destroy($id, $dupChecker = false, $api = false)
    {
        $data = Ref::find($id);

        //Todo change this behavior, don't return forbidden, but close window if user is not admin
        abort_if(Auth()->user()?->isWebsite() ||
            Auth()->user()?->hasRole('Guest'), '403');

        if ($data === null) {
            return self::missingDeletedRefResponse($id, $dupChecker);
        }

        //todo lang
        //Check if user has permission to delete!
        abort_if(!self::checkIfUserHasPermissionForID($data, 'delete-ref', 'delete-only-own-ref', 'delete-only-group-ref'), 403);
        abort_if(!self::checkIfUserCanDeleteRefWithGroup($data, 'delete-ref', 'delete-only-own-ref', 'delete-only-group-ref'), 403, __('You do not have permission to delete this ref!'));


        if ($data !== null) {

            try {
                $elasticsearchDeleteWarning = null;
                //detach refs in name_refs
                //detach names not used anymore!
                try {

                    $nameIds = $data->names->pluck('id');
                    $name_ref_ids = Name_ref::where('ref_id', '=', $id)->pluck('id');
                    Name_ref::destroy($name_ref_ids);

                    foreach ($nameIds as $nameId) {
                        if (count(Name_ref::where('name_id', '=', $nameId)->pluck('id')) == 0) {
                            Name::destroy($nameId);
                        }
                    }
                    $successNrefs = true;

                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }

                //detach places
                try {
                    $geo_placeId = $data->places()->pluck('place_id');
                    $data->places()->detach($geo_placeId);
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }
                //detach parents and children
                try {
                    $childParentColums = ['child_tr_id', 'child_adapt_id', 'child_pub_id'];
                    foreach ($childParentColums as $childParentColum) {
                        $parentsId = $data->parents($childParentColum)->get();
                        $childrenId = $data->children($childParentColum)->get();
                        $data->parents($childParentColum)->detach($parentsId);
                        $data->children($childParentColum)->detach($childrenId);
                    }
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }
                // delete group
                try {
                    $groups = $data->groups()->pluck('group_id');
                    $data->groups()->detach($groups);
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }
                // delete keywords
                try {
                    $data->keywordItems()->detach();
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }

                //delete Identifiers
                try {
                    $data->identifiers()->delete();
                    $successID = true;
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }

                //delete files
                //check first if this if we still need the file on the server
                try {
                    $files = $data->files;
                    if (count($files) > 0) {
                        foreach ($files as $file) {
                            $uses = count(file::where("name", "=", $file->name)->get());
                            if ($uses == 1) {
                                //delete file from server!!
                                //Todo use var as url!!
                                $fileAndPath = FileController::getUploadsPath($file->name);
                                try {
                                    FileController::uploadsStorage()->delete($fileAndPath);
                                } catch (\Throwable $e) {
                                    return back()->with('alert-danger', $e->getMessage());
                                }
                            }
                            app(\Yarm\Yarm\Services\ExtensionRegistry::class)
                                ->first('reading-list.remove-file', (int) $file->id);
                            $file->delete($file->id);
                        }
                    }
                    $successFI = true;
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }

                //delete files from Elasticsearch
                $searchIndex = app(SearchIndex::class);
                if ($searchIndex->available()) {
                    try {
                        $searchIndex->removeReference($data);

                        $successFES = true;
                    } catch (\Throwable $e) {
                        Log::warning('Elasticsearch cleanup failed during ref delete; continuing database delete', [
                            'ref_id' => $id,
                            'message' => $e->getMessage(),
                        ]);
                        $elasticsearchDeleteWarning = $e->getMessage();
                        $successFES = true;
                    }
                } else {
                    $successFES = true;
                }

                $success = $data->delete();

                //delete refs from Group_refs
                try {
                    $groupRefs = Group_ref::where('ref_id', '=', $id);
                    $groupRefs->delete();
                    $successGrefs = true;
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }

            } catch (\Throwable $e) {
                //Todo undo Delete???
                return back()->with('alert-danger', $e->getMessage());
            }

            if ($dupChecker == true) {
                return [true, __('ref deleted'), $elasticsearchDeleteWarning];
            }
            //Todo lang
            //ToDo change Logic copy first and check afterwards
            if ($success === true && $successFI === true
                && $successFES === true && $successGrefs === true && $successNrefs === true) {
                $successMsg = __('ID = :id succesfully deleted!', ['id' => $id]);
                if ($elasticsearchDeleteWarning !== null) {
                    Session()->now('alert-warning', $successMsg . ' ' . __('Elasticsearch cleanup failed; the search index may need refresh.'));
                } else {
                    Session()->now('alert-success', $successMsg);
                }
                return view('yarm::ydbviews.add_edit.inc.deleted');
            }
        } else {
            if ($dupChecker == true) {
                return [false, __('Nothing deleted -ID :id not found!', ['id' => $id])];
            } else {

                $noSuccess = __('Nothing deleted -ID :id not found!', ['id' => $id]);
                Session()->now('alert-danger', $noSuccess);
                return view('yarm::ydbviews.add_edit.inc.deleted');
            }
        }
    }

    private static function missingDeletedRefResponse($id, bool $dupChecker = false)
    {
        if ($dupChecker == true) {
            return [false, __('Nothing deleted -ID :id not found!', ['id' => $id])];
        }

        $noSuccess = __('Nothing deleted -ID :id not found!', ['id' => $id]);
        Session()->now('alert-danger', $noSuccess);
        return view('yarm::ydbviews.add_edit.inc.deleted');
    }

    /**
     * @param $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public
    static function edit($id, Request $request)
    {
        if (Session::has('updated_ref')) Session::remove('updated_ref');
        $current_page = $request->query('page');
        if (str_contains($id, '&p')) [$id, $current_page] = explode('&p', $id);

        //Check if User has Permissions
        list($access, $path) = \Yarm\Yarm\Http\Controllers\Auth\LoginController::CheckLoginVerification();
        if ($access == false) return redirect($path);

        //set request params if available
        $ref = Ref::find($id);
        //if ref don't exist!
        //if $ref not valid (not type_id, no year, no title)
        //don't do this, then, then is the user puts 0 isn't possible to make corrections anymore
        //abort_if(($ref == null | $ref->type_id == null | $ref->year == null | empty($ref->title)), 403);
        abort_if($ref == null, 403);

        abort_if(!self::checkIfUserHasPermissionForID($ref, 'edit-ref', 'edit-only-own-ref', 'edit-only-group-ref'), 403);

        if ($ref === null) {
            return Redirect::to('/')->with('alert-danger', __('ID :id: not found!', ['id' => $id]));
        } else {
            $data = app(RefFormPreparationService::class)->buildEditData($ref, $request, $current_page ?? null);
            return view('yarm::ydbviews.add_edit.edit')->with(self::addDropDownData($data, $id));
        }
    }

    private
    static function setRequestValues(Request $request)
    {
        return app(RefFormPreparationService::class)->setRequestValues($request);
    }

    /**
     * @param $request
     * @param $ref
     * @return mixed $ref
     */
    public
    static function fillRef($request, $ref)
    {
        return app(RefWritePreparationService::class)->fillRef($request, $ref);
    }

    /**
     * @param $request
     * @param $id
     * @return Ref
     */
    public
    static function findOrCreateRef($request, $id)
    {
        return app(RefWritePreparationService::class)->findOrCreateRef($request, $id);
    }

    /**
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public
    function index()
    {
        if (auth()->user() && !auth()->user()->hasVerifiedEmail())
            return redirect('email/verify');
        else
            return view('yarm::ydbviews.home.index');
    }

    /**
     * @param Request $request
     * @param $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public
    function show(Request $request, $id)
    {
        $currentPage = $request->query('page');
        if (str_contains($id, '&p')) {
            [$id, $currentPage] = explode('&p', $id, 2);
        }

        //Check if User has Permissions
        list($access, $path) = \Yarm\Yarm\Http\Controllers\Auth\LoginController::CheckLoginVerification();
        if ($access == false) return redirect($path);

        $ref = app(\Yarm\Yarm\Services\SearchRecordAccess::class)
            ->scopeRecords(Ref::query(), $request)->find($id);

        if (is_null($ref)) {
            $noSuccess = __('Nothing to show - Id :id not found!', ['id' => $id]);
            Session()->now('alert-danger', $noSuccess);
            return view('yarm::ydbviews.add_edit.deleted');
        }

        $data = $ref->prepareDataset(false, true, auth()->user()?->isWebsite() ?? false);
        if (filter_var($currentPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
            $data['redirect']['backToList'] = url()->query(url()->previous(), [
                'page' => (int) $currentPage,
            ]);
        }
        $art = $this->setArt($data);

        return self::gotoDetailspage($data, $ref, $art);

//        return view('yarm::ydbviews.details.details')->with([
//            'data' => $data,
//            'arrayPersons1' => ['txtwriter', 'translator', 'actor', 'choreographer', 'composer', 'corporate', 'director', 'producer'],
//            'arrayPersons2' => ['editor', 'illustrator', 'preface_postface'],
//            'ref' => $ref,
//            'art' => $art]);
    }

    public static
    function setArt($data)
    {

        $art = false;

        if ($data['literature'] == 'true'
            || $data['literature'] == 1
            || in_array((int) $data['genre_id'], app(\Yarm\Yarm\Services\ReferenceDataResolver::class)->ids('genre', [
                'Architecture', 'Arts', 'Drama', 'Music', 'Painting', 'Poetry', 'Prose', 'Sculpture',
            ]), true)
            || in_array($data['genre_id'], ['Architecture', 'Arts', 'Drama', 'Music', 'Painting', 'Poetry', 'Prose', 'Sculpture']))
            $art = true;

        return $art;
    }

    public
    static function useGeoplace4Place($request)
    {
        app(RefWritePreparationService::class)->useGeoplaceForPlace($request);
    }

    /**
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public static
    function store(Request $request, $extensionFileUploader = false)
    {
        // Also guard direct extension calls; the uploader flag is not authorization.
        \Illuminate\Support\Facades\Gate::authorize('create-ref');
        //Todo change this behavior, don't return forbidden, but close window if user is not admin
        abort_if(Auth()->user()?->isWebsite() ||
            Auth()->user()?->hasRole('Guest'), '403');

        $request->validate(['edition' => 'nullable|integer|between:-32768,32767'], [
            'edition.integer' => __('Edition must be a whole number, for example 2.'),
        ]);

        //Check valid request to prevent XSS!
        list($isValid, $error_messages) = ValidationController::validateRequest($request);

        //Return back with error message
        if ($isValid == false) {
            return redirect()->back()->withInput()
                ->with('alert-danger', $error_messages);
        }

        app(RefWritePreparationService::class)->normalizeCreateStatus($request);

        $ref = new Ref;

        //add user_id
        $ref['user_id'] = Auth::id();
        //use geo_place if place = empty
        self::useGeoplace4Place($request);

        // fill and save ref (fill() not used because of many arrays in request(all)
        $ref = self::fillRef($request, $ref);
        //save ref
        try {
            $success = $ref->save();
            $request->lastRefId = $ref->id;
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('alert-danger', __('Unable to save the record. Please try again.'));
        }

        if ($success === true) {
            //add persons and roles to names and roles
            try {
                self::addNamesAndUpdateName_Ref($request, $ref->id);
            } catch (\Throwable $e) {
                return back()->with('alert-danger', $e->getMessage());
            }

            //store geo_place id(s) in pivot
            try {
                //$ref->places()->attach($request->geo_place);
                //check if Place can be reused in next create / update
                //try {
                self::checkIfPlaceCanBeReused($request, $ref);
                //} catch (\Throwable $e) {
                //    return back()->with('alert-danger', $e->getMessage());
                //}
            } catch (\Throwable $e) {
                return back()->with('alert-danger', $e->getMessage());
            }

            //store / update parents and children not for yarm-core
            if (config('yarm-core') != True) {
                try {
                    $ref = self::updateParentsAndChildren($request, $ref);
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }
            }

            // Store groups
            $sg = self::saveOrUpdateGroups($request, $ref);
            if ($sg != true) return $sg;

            //store keywords
            $sk = self::saveOrUpdateKeywords($request, $ref);
            if ($sk != true) return $sk;

            //store files to store and table  - delete deleted files
            if (isset($request->files) && config('yarm.upload_files') == true) {
                try {
                    if (count($request->files) !== 0)
                        FileController::store($request, $ref);
                    else {
                        //store refData to ES if present
                        //Todo make function!!
                        $searchIndex = app(SearchIndex::class);
                        if ($searchIndex->available()) {
                            try {
                                $searchIndex->indexReference($ref);
                                $success = true;
                            } catch (\Throwable $e) {
                                if ($extensionFileUploader) {
                                    self::destroy($ref->id, true);
                                    return [null, $e->getMessage()];
                                } else
                                    return back()->with('alert-danger', $e->getMessage());
                            }

                        }
                    }
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }
            } else {
                //store refData to ES if present
                $searchIndex = app(SearchIndex::class);
                if ($searchIndex->available()) {
                    try {
                        $searchIndex->indexReference($ref);
                        $success = true;
                    } catch (\Throwable $e) {
                        return back()->with('alert-danger', $e->getMessage());
                    }

                }

            }


            //store identifiers to table  - delete deleted identifiers
            try {
                if ($request->i_value !== null and $request->i_value[0] !== null) {
                    IdentifierController::store($request, $ref->id);
                }
            } catch (\Throwable $e) {
                return back()->with('alert-danger', $e->getMessage());
            }

            $success = __('New Dataset created (ID = :id)', ['id' => $ref['id']]);
            Session()->now('alert-success', $success);

            $data = $ref->prepareDataset(false, true, auth()->user()?->isWebsite() ?? false);
            $art = self::setArt($data);

            //create Hash and save ref again
            $ref->hash = $ref->hash();
            $ref->save();

            app(ReferenceLifecycle::class)->persisted($ref->fresh(), 'created', 'interactive', actorId: Auth::id());

            //don't go to detail page but return $ref!
            if ($extensionFileUploader == true) {
                return [$ref, 'no Error'];
            }

            self::removeUnusedNames($request->new_ids);

            return self::gotoDetailspage($data, $ref, $art);
        }
    }


    public
    function validForUpdate($request)
    {
        //Todo change this behavior, don't return forbidden, but close window if user is not admin
        abort_if(Auth()->user()?->isWebsite() ||
            Auth()->user()?->hasRole('Guest'), '403');

        $request->validate(['edition' => 'nullable|integer|between:-32768,32767'], [
            'edition.integer' => __('Edition must be a whole number, for example 2.'),
        ]);

        //Validate request to prevent XSS!
        list($isValid, $error_messages) = ValidationController::validateRequest($request);


        return [$isValid, $error_messages];
    }

    /**
     * @param Request $request
     * @param $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector|\Illuminate\View\View
     */
    public
    function update(Request $request, $id)
    {
        if (isset($request['backToList'])) $redirect['backToList'] = $request['backToList'];
        if (Session::has('kept_refs_dups_checker')) Session::remove('kept_refs_dups_checker');
        Session::put('updated_ref', $id);
        list($valid, $error_messages) = $this->validForUpdate($request);
        if ($valid != true) {
            return redirect()->back()->withInput()
                ->with('alert-danger', $error_messages);
        }

        $ref = $this->findOrCreateRef($request, $id);

        if ($ref === null) {
            return back()->with('alert-danger', __('ID :id: not found!', ['id' => $id]));
        } else {

            //use geo_place if place = empty
            self::useGeoplace4Place($request);

            //check if user has the permission and save ref!
            abort_if(!self::checkIfUserHasPermissionForID($ref, 'update-ref', 'update-only-own-ref', 'update-only-group-ref'), 403);
            $getAndSaveRef = $this->getAndSaveRef($request, $ref);
            if (!is_array($getAndSaveRef)) return $getAndSaveRef;
            [$success, $ref] = $getAndSaveRef;

            if ($success === true) {

                //save the parts of the ref
                $savePartsOfRef = self::savePartsOfRef($request, $ref, $id);
                if (!is_array($savePartsOfRef) && !$savePartsOfRef[0]) {
                    if ($savePartsOfRef == 'No alive nodes found in your cluster') {
                        FileController::sendMailOnError('RefController - ', 'Error_ES: Unable to save data/files (Please check your Data and contact the Administrator!)! Elasticsearch: ', $savePartsOfRef, $ref->id);
                        if ($request['submitButton_Copy'] == 'Copy Record') {
                            return redirect('/' . strtolower(config('yarm.sys_name')) . '/refs/' . $ref->id)
                                ->with('alert-danger', 'This is a copy of ' . $id . ' - Error_ES2: Unable to save data/files (Please check your Data and contact the Administrator!)! Elasticsearch: ' . $savePartsOfRef . '!');
                        } else {
                            return redirect('/' . strtolower(config('yarm.sys_name')) . '/refs/' . $ref->id)
                                ->with('alert-danger', 'Data ID ' . $id . ' Error_ES2b: Unable to save Data/Files (Please check your Data and contact the Administrator!)! Elasticsearch: ' . $savePartsOfRef . '!');
                        }
                    } else
                        return redirect('/' . strtolower(config('yarm.sys_name')) . '/refs/' . $ref->id)
                            ->with('alert-danger', 'Data ID ' . $id . ' Error: ' . $savePartsOfRef . '!');
                }

                if (!is_array($savePartsOfRef) && $savePartsOfRef[0] !== true) {
                    return redirect('/' . strtolower(config('yarm.sys_name')) . '/refs/' . $ref->id)
                        ->with('alert-danger', 'Data ID ' . $id . ' Error updating data: Unable to save Data/Files (Please check your Data and contact the Administrator!)! Error: ' . $savePartsOfRef . '!');
                }
                $ref = $savePartsOfRef[1];
                //Todo create Error if no succes!!

                //return to details or to edit
                if ($request['submitButton_Copy'] == 'Copy Record') {
                    app(ReferenceLifecycle::class)->persisted($ref->fresh(), 'created', 'interactive-copy', actorId: Auth::id());
                    $names = $ref->RolesWithNames();
                    $data = [
                        'ref' => $ref,
                        'names' => $names
                    ];
                    return redirect('/' . strtolower(config('yarm.sys_name')) . '/refs/' . $ref->id . '/edit')
                        ->with(self::addDropDownData($data, $ref->id))
                        ->with('success', __('This is a copy of ref: :id!', ['id' => $id]));
                } else {
                    $success = __('Data ID :id updated!', ['id' => $ref['id']]);
                    Session()->now('alert-success', $success);

                    // Group links already reflect the submitted edit selection.
                    // A preselected create default must not undo a manual removal.

                    //Todo refactor - we use 3 times the same .... store, update, show
                    $data = $ref->prepareDataset(false, true, auth()->user()?->isWebsite() ?? false);
                    $data['redirect'] = $redirect ?? null;
                    $art = $this::setArt($data);

                    self::removeUnusedNames($request->new_ids);

                    //create Hash
                    $ref->hash = $ref->hash();
                    $ref->save();

                    app(ReferenceLifecycle::class)->persisted($ref->fresh(), 'updated', 'interactive', actorId: Auth::id());

                    if ($request->redirect) {
                        // Todo Lang
                        return redirect($request->pageUrl . '?page=' . $request->page)
                            ->with('alert-success', __('The ref with id :id has been edited succesfully.', ['id' => $ref->id]));
                    } else {
                        return $this->gotoDetailspage($data, $ref, $art);
                    }
                }
            }
        }
    }

    public
    static function savePartsOfRef($request, $ref, $id, $dupChecker = false)
    {
        return app(RefSaveWorkflowService::class)->savePartsOfRef(
            $request,
            $ref,
            $id,
            $dupChecker,
            fn($request, $refId) => self::addNamesAndUpdateName_Ref($request, $refId),
            fn($request) => self::useGeoplace4Place($request),
            fn($request, $ref) => self::updateGeoPlace($request, $ref),
            fn($request, $ref) => self::saveOrUpdateGroups($request, $ref),
            fn($request, $ref) => self::saveOrUpdateKeywords($request, $ref),
            fn($request, $ref, $dupChecker) => self::storeOrUpdateParentChild($request, $ref, $dupChecker),
            fn($request, $ref, $dupChecker) => self::storeOrDeleteFiles($request, $ref, $dupChecker),
            fn($request, $id) => self::storeOrDeleteIdentifiers($request, $id)
        );
    }



    private static function selectView($ref, $data)
    {
        [$view, $data] = app(ReferenceDetailViewRegistry::class)->resolve($ref, $data);

        return [$view, $data];
    }

    public
    static function gotoDetailspage($data, $ref, $art)
    {
        //convert Notes Markdown to HTML for view
        //This is already done in prepareDataset
//        if (isset($data['notes'])) {
//            $data['notes'] = $ref->convertMarkdownToHTML($data['notes']);
//        }

        $ref->loadMissing(['keywordItems:id,name', 'groups:id,name']);
        $data['keywords_string'] = $ref->keywordItems->pluck('name')->implode('; ');

        list($view,$data) = self::selectView($ref, $data);

        return view($view)->with([
            'data' => $data,
            'arrayPersons1' => ['txtwriter', 'translator', 'actor', 'choreographer', 'composer', 'corporate', 'director', 'producer'],
            'arrayPersons2' => ['editor', 'illustrator', 'preface_postface'],
            'ref' => $ref,
            'art' => $art,
            'isWebsiteUser' => auth()->user()?->isWebsite() ?? false,
        ]);
    }

    public
    static function storeDataToGroup($ref)
    {
        $preselectedGroup = Group_user::preselectedGroup(Auth::id());
        if (isset($preselectedGroup)) {
            $alreadyStored = Group_ref::where('group_id', '=', $preselectedGroup->group_id)
                ->where('ref_id', '=', $ref['id'])
                ->first();
            if (!isset($alreadyStored)) {
                $refData = new Group_ref();
                $refData->group_id = $preselectedGroup->group_id;
                $refData->timestamps = true;
                $refData->ref_id = $ref['id'];
                $refData->save();
            }
        }
    }

    public
    static function getAndSaveRef($request, $ref)
    {
        return app(RefSaveWorkflowService::class)->getAndSaveRef(
            $request,
            $ref,
            fn($request, $ref) => self::fillRef($request, $ref)
        );
    }


    public
    static function saveOrUpdateGroups($request, $ref)
    {
        return app(RefRelationPersistenceService::class)->saveOrUpdateGroups($request, $ref);
    }

    public
    static function saveOrUpdateKeywords($request, $ref)
    {
        return app(RefRelationPersistenceService::class)->saveOrUpdateKeywords($request, $ref);
    }

    public
    static function updateGeoPlace($request, $ref)
    {
        return app(RefRelationPersistenceService::class)->updateGeoPlace($request, $ref);
    }

    public
    static function storeOrUpdateParentChild($request, $ref, $dupChecker = false)
    {
        return app(RefRelationPersistenceService::class)->storeOrUpdateParentChild($request, $ref, $dupChecker);
    }

    public
    static function storeOrDeleteIdentifiers($request, $id)
    {
        return app(RefRelationPersistenceService::class)->storeOrDeleteIdentifiers($request, $id);
    }

    public
    static function storeOrDeleteFiles($request, $ref, $dupChecker = false)
    {
        return app(RefRelationPersistenceService::class)->storeOrDeleteFiles($request, $ref, $dupChecker);

    }

    /**
     * @param $request
     * @param $ref
     * @return mixed $ref
     */
    public
    static function updateParentsAndChildren($request, $ref)
    {
        $childParentColums = ['child_tr_id', 'child_adapt_id', 'child_pub_id'];

        foreach ($childParentColums as $childParentColum) {
            $parentsId = $ref->parents($childParentColum)->get();
            $childrenId = $ref->children($childParentColum)->get();

            $requestFieldP = 'parent' . substr($childParentColum, strpos($childParentColum, '_') + 1);
            $requestFieldC = 'child' . substr($childParentColum, strpos($childParentColum, '_') + 1);

            $ref->parents($childParentColum)->detach($parentsId);
            $ref->parents($childParentColum)->attach($request->$requestFieldP);
            $ref->children($childParentColum)->detach($childrenId);
            $ref->children($childParentColum)->attach($request->$requestFieldC);
        }

        return $ref;
    }

    public
    static function removeUnusedNames($ids)
    {
        if (isset($ids)) {
            $new_ids = explode(',', $ids);
            foreach ($new_ids as $id) {
                $name_ref = Name_ref::where('name_id', '=', $id)->first();
                if (!isset($name_ref)) {
                    Name::find($id)->delete();
                }
            }
        }
    }

    public
    function getNamesData(Request $request)
    {
        if ($request->ajax()) {
            $ref = app(\Yarm\Yarm\Services\SearchRecordAccess::class)
                ->scopeRecords(Ref::query(), $request)->findOrFail($request->id);
            return $ref->NamesWithData()->map(function ($name) {
                $name->person_information_html = app(\Yarm\Yarm\Services\PersonInformation::class)->html($name->information);
                return $name;
            });
        }
    }

    public
    function createNewName(Request $request)
    {
        abort_unless(auth()->check() && \Illuminate\Support\Facades\Gate::any([
            'create-ref', 'update-ref', 'update-only-own-ref', 'update-only-group-ref',
        ]), 403);
        try {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            $nameExists = Name::where('name', '=', $request->name)->where('first_name', '=', $request->first_name)->lockForUpdate()->first();
            if (!isset($nameExists)) {
                $newName = new Name;
                foreach ($newName->getFillable() as $attribute) {
                    if ($attribute == 'checked') {
                        $newName->$attribute = 'true';
                    } else {
                        $newName->$attribute = is_array($request->$attribute) ? implode(";", $request->$attribute) : $request->$attribute;
                    }
                }
                $newName->information = app(\Yarm\Yarm\Services\PersonInformation::class)->saveEditor($newName->information, $request);
                $newName->save();
                return $newName;
            } else {
                app(\Yarm\Yarm\Services\PersonWriteAccess::class)->authorizeExisting($nameExists, $request);
                foreach ($nameExists->getFillable() as $attribute) {
                    if ($attribute === 'information') {
                        if ($request->exists('information')) {
                            $nameExists->information = app(\Yarm\Yarm\Services\PersonInformation::class)
                                ->editorValue($nameExists->information, $request->input('information'), $request->boolean('information_manual_only'));
                        }
                    } elseif ($attribute == 'checked') {
                        $nameExists->$attribute = 'true';
                    } elseif ($request->exists($attribute)) {
                        $nameExists->$attribute = is_array($request->$attribute) ? implode(";", $request->$attribute) : $request->$attribute;
                    }
                }
                $nameExists->information = app(\Yarm\Yarm\Services\PersonInformation::class)->saveEditor($nameExists->information, $request);
                $nameExists->update();
                return $nameExists;
            }
            });
        } catch (\Illuminate\Validation\ValidationException $exception) {
            throw $exception;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            throw $exception;
        } catch (\Throwable $th) {
            report($th);
            return response()->json(['message' => __('Unable to save the person record.')], 500);
        }
    }

    public
    function updateName(Request $request)
    {
        abort_unless(auth()->check() && \Illuminate\Support\Facades\Gate::any([
            'create-ref', 'update-ref', 'update-only-own-ref', 'update-only-group-ref',
        ]), 403);
            return \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
                $name = Name::whereKey($request->id)->lockForUpdate()->firstOrFail();
                app(\Yarm\Yarm\Services\PersonWriteAccess::class)->authorizeExisting($name, $request);
                foreach ($name->getFillable() as $attribute) {
                    if ($attribute === 'information') {
                        if ($request->exists('information')) {
                            $name->information = app(\Yarm\Yarm\Services\PersonInformation::class)
                                ->editorValue($name->information, $request->input('information'), $request->boolean('information_manual_only'));
                        }
                    } elseif ($attribute === 'checked') {
                        $name->checked = 'true';
                    } elseif ($request->exists($attribute)) {
                        $name->$attribute = is_array($request->$attribute) ? implode(';', $request->$attribute) : $request->$attribute;
                    }
                }
                $name->information = app(\Yarm\Yarm\Services\PersonInformation::class)->saveEditor($name->information, $request);
                $name->save();
                return $name;
            });
    }

    /*public function getCommentsOnPublication(Request $request)
    {
        try {
            return Ref::select('id', 'title', 'subtitle', 'comments_on_publication')->find($request->id);
        } catch (\Throwable $th) {
            return $th;
        }
    }*/

}
