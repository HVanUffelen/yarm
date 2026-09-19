<?php

namespace Yarm\Yarm\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yarm\Yarm\Http\Controllers\Api\ApiBaseController as ApiBaseController;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Http\Controllers\RefController;
use Yarm\Yarm\Http\Controllers\SearchController;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Group_ref;
use Yarm\Yarm\Models\License;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Name_ref;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Services\ApiRefPreparationService;
use Yarm\Yarm\Services\ApiRefModsService;
use Yarm\Yarm\Services\ApiRefQueryService;
use Yarm\Yarm\Services\ApiRefResponseService;
use Yarm\Yarm\Services\ApiRefShowService;
use Yarm\Yarm\Services\ApiRefWriteWorkflowService;
use Yarm\Yarm\Services\DistinctRefPaginator;
use Yarm\Yarm\Support\ElasticsearchSupport;


class ApiRefController extends ApiBaseController
{
    private function normalizeApiPayload(Request $request): Request
    {
        $content = trim((string) $request->getContent());
        if ($content === '') {
            return $request;
        }

        $payload = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($payload)) {
            return $request;
        }

        $request->merge($payload);

        return $request;
    }

    private function createJsonRequestFromArray(array $payload, string $method = 'PUT'): Request
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $request = Request::create(
            '/',
            $method,
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
            ],
            $json === false ? '{}' : $json
        );

        $request->replace($payload);
        $request->setUserResolver(static fn () => Auth::user());

        return $request;
    }


    private static function setVarExcluded()
    {
        return ['hash', 'updated_at', 'created_at', 'version', 'no_dups'];
    }

    private function api_createNewSearchRequest($request)
    {
        return app(ApiRefPreparationService::class)->createNewSearchRequest($request);
    }

    private static function api_fillRef($request, $ref, $update = false)
    {
        return app(ApiRefPreparationService::class)->fillRef($request, $ref, $update);
    }

    private static function api_addNamesAndUpdateName_Ref($request, $id)
    {
        return app(ApiRefPreparationService::class)->addNamesAndUpdateNameRef($request, $id);
    }

    private static function api_storeKeywords($request, $ref)
    {
        return app(ApiRefPreparationService::class)->storeKeywords($request, $ref);
    }

    private static function api_storeIdentifiers($request, $id)
    {
        return app(ApiRefPreparationService::class)->storeIdentifiers($request, $id);
    }

    /*private static function api_storeFiles($file, $refId, $author = null, $comment, $license, $ready4Phaedra)
    {
        foreach ($request->files as $file) {
            //add file to table and store
            $extension = $file->getClientOriginalExtension();
            $allowedfileExtension = explode(',', config('yarm.upload_filetypes', "pdf,jpg,jpeg,png,docx,rtf,doc,txt,zip,xml,html,htm,mp3,mp4,mp2,wmv"));
            $check = in_array(strtolower($extension), $allowedfileExtension);

            //If !$check return Error
            if ($check) {
                $newFile = new file;
                $newFile['ref_id'] = $refId;

                (!isset($file->comment)) ? $newFile['comment'] = '' : $newFile['comment'] = $file->comment;
                ($file->r4phaidra == true) ? $newFile['r4phaidra'] = 1 : $newFile['r4phaidra'] = 0;

                //Todo check if license is not empty and valid!
                $newFile['license_id'] = $file->license;

                try {
                    $success = $newFile->save();
                    if ($success) {
                        //$file_id = $newFile->id;
                        //$filesArray[$i] = strval($file_id);
                        $fileName = FileController::createFilename($author, $newFile->id, $id, $extension);
                        //update name
                        $newFile['name'] = $fileName;
                        $newFile->timestamps = true;
                        $saving_success = $newFile->save();
                    }
                    //toDo change Errormessages
                } catch (\Throwable $e) {
                    self::sendMailOnError('Error 1a - FileController', 'Error saving File!', $e, $file_id);
                    return back()->with('alert-danger', 'Error 1 adding file to storage! File id =  ' . $file_id);
                }

                if ($saving_success === true) {
                    try {
                        //save to storage
                        FileController::addFileToStorage($file, $fileName, $file_id);
                        //Todo change ErrorMessages
                    } catch (\Throwable $e) {
                        self::sendMailOnError('Error 1b - FileController', 'Error adding file to storage! !', $e, $file_id);
                        return back()->with('alert-danger', 'Error 1 adding file to storage! File id =  ' . $file_id);
                    }
                }

                //add file to Elasticsearch
                if (ElasticsearchSupport::isAvailable()) {
                    if (!$newFile->id or $newFile->id == 0) {
                        self::sendMailOnError('Error 1c - FileController', 'No fileId!', '', '0');
                        //change ErrorMessages
                        return back()->with('Error 1c - FileController', 'No fileId!', '', '0');
                    }
                    $errorEs = Null;
                    try {

                        //load roles to session if session key roles is no present! = Necessary if user store File to ES before sessions has key roles
                        $sessionRoles = Role::roles();

                        $errorEs = ElasticsearchController::storeFilesToElasticSearch($newFile);
                        //Todo change ErrorMessages
                        if ($errorEs !== Null) {
                            FileController::sendMailOnError($errorEs[0], $errorEs[1], $errorEs[2], $errorEs[3]);
                            return back()->with('alert-danger', 'Error 1e, saving file to Elasticsearch. File id =' . $newFile->id . '). Please contact the administrator');
                        }
                    } catch (\Throwable $e) {
                        self::sendMailOnError("Error 1d - Store File to Elasticsearch", $errorEs, $e, $newFile->id);
                        return back()->with($errorEs);
                    }
                }

            } else {
                return back()->with('alert-danger', 'Upload not allowed!');
            }


        }
    }*/

    private
    static function api_checkPermissions($id, $mode)
    {
        if (!Auth::user() || Auth::user()->roles()->first() === null) {
            return [null, false];
        }

        if (Auth::user()?->isWebsite() || Auth::user()?->hasRole('Guest')) {
            return [null, false];
        }

        if ($mode === 'store') {
            return [null, true];
        }

        $data = Ref::find($id);
        if (!isset($data)) {
            return [null, null];
        }

        if ($mode === 'delete') {
            if (!RefController::checkIfUserHasPermissionForID($data, 'delete-ref', 'delete-only-own-ref', 'delete-only-group-ref')
                || !RefController::checkIfUserCanDeleteRefWithGroup($data)) {
                return [null, false];
            }

            return [$data, true];
        }

        if ($mode === 'update') {
            if (!RefController::checkIfUserHasPermissionForID($data, 'update-ref', 'update-only-own-ref', 'update-only-group-ref')) {
                return [null, false];
            }

            return [$data, true];
        }

        if ($mode === 'show') {
            if (!RefController::checkIfUserHasPermissionForID($data, 'edit-ref', 'edit-only-own-ref', 'edit-only-group-ref')) {
                return [null, false];
            }

            return [$data, true];
        }

        return [$data, true];
    }

    private
    static function api_addInfo4Response($ref)
    {
        return app(ApiRefResponseService::class)->addInfoForResponse($ref);
    }

    private
    function api_makeQuery4DataRequest($request, $roles, $queryLib)
    {
        return app(ApiRefQueryService::class)->makeQueryForDataRequest($request, $roles, $queryLib);
    }

    public
    function destroy($id)
    {

        //Check if $id is a number
        if (!is_numeric($id)) {
            return $this->sendError('Error: Id is not numeric!', '', 403);
        }

        //update expiration Date token
        if (AuthController::keepAlive(false) != true) {
            return $this->sendError('Error: Update expiration date token not possible', '', 500);
        }

        //check if user has necessary permissions
        list($data, $permission) = $this->api_checkPermissions($id, 'delete');
        if ($permission === false)
            return $this->sendError('Error: Method not allowed, no permissions', '', 403);


        if ($data !== null) {

            try {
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
                    return $this->sendError('Detaching Names: Error', '', 500);
                }

                //detach places
                try {
                    $geo_placeId = $data->places()->pluck('place_id');
                    $data->places()->detach($geo_placeId);
                } catch (\Throwable $e) {
                    return $this->sendError('Error on detaching Places.', '', 500);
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
                    return $this->sendError('Error on detaching Parents/Children.', '', 500);
                }
                // delete group
                try {
                    $groups = $data->groups()->pluck('group_id');
                    $data->groups()->detach($groups);
                } catch (\Throwable $e) {
                    return $this->sendError('Error on detaching Groups.', '', 500);
                }

                //delete refs from Group_refs
                try {
                    $groupRefs = Group_ref::where('ref_id', '=', $id);
                    $groupRefs->delete();
                    $successGrefs = true;
                } catch (\Throwable $e) {
                    return $this->sendError('Error on deleting ref in group_ref.', '', 500);
                }
                // delete keywords
                try {
                    $data->keywords()->detach();
                } catch (\Throwable $e) {
                    return $this->sendError('Error on detaching Keywords.', '', 500);
                }

                //delete comments
                //Todo use localisation for all 'alert-danger, 'Info on Error: ' . $e->getMessage();
                if (config('comments.present') == true) {
                    try {
                        $data->comments()->delete();
                        $successComments = true;
                    } catch (\Throwable $e) {
                        return $this->sendError('Error on detaching Comments.', '', 500);
                    }
                } else $successComments = true;

                //delete Identifiers
                try {
                    $data->identifiers()->delete();
                    $successID = true;
                } catch (\Throwable $e) {
                    return $this->sendError('Error on deleting Identifiers.', '', 500);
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
                                    return $this->sendError('Error deleting file in storage', '', 500);
                                }
                            }
                            if (config('bookshelf.bookshelf_present') == true) {
                                try {
                                    FileController::deleteFileFromShelf($file->id);
                                } catch (\Throwable $e) {
                                    return $this->sendError('Error on deleting Files from bookshelf.', '', 500);
                                }
                            }
                            $file->delete($file->id);
                        }
                    }
                    $successFI = true;
                } catch (\Throwable $e) {
                    return $this->sendError('Error on deleting Files.', '', 500);
                }

                //delete files from Elasticsearch
                $esCleanup = $this->api_deleteFromElasticsearchIfPresent(function () use ($data) {
                    $Es_model = ElasticsearchSupport::model();
                    if ($Es_model === null) {
                        return;
                    }
                    $index = config('elasticsearch.default_index', 'refs');
                    $files = $data->files;
                    if (count($files) > 0) {
                        foreach ($files as $file) {
                            $Es_model->deleteId($index, $file->id);
                        }
                    }

                    $Es_model->deleteId($index, $data->id, 'RefId_');
                });
                $success = $data->delete();

            } catch (\Throwable $e) {
                //Todo undo Delete???
                return $this->sendError('Error deleting Ref', '', 500);
            }


            //Todo lang
            //ToDo change Logic copy first and check afterwards
            if ($success === true && $successComments === true && $successFI === true
                && $successGrefs === true && $successNrefs === true) {
                //$results['Status'] = 'Success';
                $results['Id'] = $id;
                $results['es_cleanup'] = $esCleanup;
                return $this->sendResponse($results, 'Ref successfully deleted.', 200);
            }

            return $this->sendError('Error deleting ref', 'Delete finished incompletely', 500);
        } else {
            return $this->sendError('Error deleting ref', 'Id not Found', 404);
        }
    }

    public
    function search(Request $request)
    {
        //token: update expiration Date
        if (AuthController::keepAlive(false) != true) {
            return $this->sendError('Error: Search not allowed - Date Token expired', '', 401);
        }

        //check if json is invalid
        if ($request->getContent() != '') {
            json_decode($request->getContent());
            if (json_last_error() !== 0)
                return $this->sendError('Invalid json', '', 400);
        }


        $request = $this->api_createNewSearchRequest($request);

        $offset = (!isset($request['offset'])) ? null : $request['offset'];
        $limit = (!isset($request['limit'])) ? null : $request['limit'];
        $pagination = (!isset($request['pagination'])) ? false : (($request['pagination'] == 'true') ? true : false);
        $page = (!isset($request['page'])) ? 1 : $request['page'];

        $roles = Role::roles();
        $queryLib = SearchController::setQueryLib($request);
        $query = $this->api_makeQuery4DataRequest($request, $roles, $queryLib);

        //check on pagination and offset
        $dataLastPage = 1;

        try {

            if ($pagination !== true) {
                if ($offset !== null && $limit !== null) {
                    $ids = (clone $query)
                        ->select('refs.id')
                        ->groupBy('refs.id')
                        ->offset($offset)
                        ->limit($limit)
                        ->pluck('refs.id');
                } else {
                    $ids = (clone $query)
                        ->select('refs.id')
                        ->groupBy('refs.id')
                        ->pluck('refs.id');
                }
            } else {
                $limit = ($limit == null) ? 15 : $limit;
                $pageData = DistinctRefPaginator::paginate($query, (int) $limit, 'page', (int) $page);
                $ids = $pageData->getCollection()->pluck('id');
                $dataLastPage = $pageData->lastPage();
            }
        } catch (\Throwable $e) {
            //Todo lang
            return ApiBaseController::sendError('Search: ERROR', 'Invalid database query', 500);
        }

        $dataTotal = (clone $query)->distinct()->count('refs.id');

        if (!isset($ids) || count($ids) == 0) {
            return $this->sendError('Empty result. No data found', '', 200);
        } else {
            $resultArray = [];
            $resultInfo = [];
            $resultInfo['message'] = 'EODS';
            $resultInfo['dataTotal'] = $dataTotal;
            $resultInfo['dataCount'] = count($ids);
            if ($pagination) {
                $resultInfo['pagination'] = $pagination;
                $resultInfo['currentPage'] = intval($page);
                $resultInfo['lastPage'] = $dataLastPage;
            }

            foreach ($ids as $id) {
                $ref = Ref::find($id)->makeHidden($this->setVarExcluded());
                if ($ref == null) {
                    $data['id'] = $id;
                    return $this->sendError('Error: Ref not found.', $data, 500);
                } else {
                    $resultArray[] = $this->api_addInfo4Response($ref);
                }
            }
            if (empty($resultArray)) {
                return $this->sendError('Empty result. No data found', '', 200);
            } else {
                return $this->sendResponse($resultArray, $resultInfo, 200);
            }
        }
    }

    private
    static function api_convertToMods($ref, $fileId)
    {
        return app(ApiRefModsService::class)->convertToMods($ref, $fileId);
    }

    private function api_deleteFromElasticsearchIfPresent(callable $callback): array
    {
        if (!ElasticsearchSupport::isAvailable()) {
            return [
                'status' => 'skipped',
                'error' => null,
            ];
        }

        try {
            $callback();
        } catch (\Throwable $e) {
            report($e);
            return [
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }

        return [
            'status' => 'deleted',
            'error' => null,
        ];
    }

    public
    function showMods($fileId)
    {
        //Check if $fileId is a number
        if (!is_numeric($fileId)) {
            return $this->sendError('Error: File ID has to be a number!', '', 403);
        }

        if (AuthController::keepAlive(false) != true) {
            return $this->sendError('Error: Update expiration date token not possible', 401);
        }

        try {
            $ref = app(ApiRefShowService::class)->loadRefForMods($fileId);
        } catch (\Throwable $e) {
            return $this->sendError('Error: File ID (' . $fileId . ') not found', '', 404);
        }

        if ($ref !== null)
            $mods = $this->api_convertToMods($ref, $fileId);
        else
            return $this->sendError('Error: No data found', '', 404);

        return $this->sendResponse($mods, '', 200);

    }

    public
    function show($id)
    {

        //Check if $id is a number
        if (!is_numeric($id)) {
            return $this->sendError('Error: Id has to be a number', '', 403);
        }

        /*list($data, $permission) = $this->api_checkPermissions($id, 'show');
        if ($permission === false)
            return $this->sendError('Error: Method not allowed, no permissions', '', 403);*/

        //token: update expiration Date
        if (AuthController::keepAlive(false) != true) {
            return $this->sendError('Error: Update expiration date token not possible', 401);
        }

        try {
            $ref = app(ApiRefShowService::class)->loadRefForShow($id, $this->setVarExcluded());
        } catch (\Throwable $e) {
            return $this->sendError('Error: ID (' . $id . ') not found', '', 404);
        }

        //check on permissions
        //abort_if(!self::checkIfUserHasPermissionForID($ref, 'edit-ref', 'edit-only-own-ref', 'edit-only-group-ref'), 403);

        $ref = $this->api_addInfo4Response($ref);

        return $this->sendResponse($ref, 'EODS', 200);

    }


    private function validateRequest($request)
    {
        $isvalid = true;
        $error_messages = null;
        $valuesArray = json_decode($request->getContent(), true);
        if (isset($valuesArray['notes'])) {
            //validate notes;
            $valid = Validator::make(
                ['notes' => str_replace('[\\<', '#pbOpen ', $valuesArray['notes'])],
                ['notes' => 'not_regex:/<[^>]*/']
            );
            if ($valid->fails()) {
                $isvalid = false;
                $error_messages = preg_replace('/[0-9]+/', '', $valid->getMessageBag()->toArray()['notes']);
            } else {
                unset ($valuesArray['notes']);
                $values = json_encode($valuesArray);
                $valid = Validator::make(
                    ['json' => $values],
                    ['json' => 'not_regex:/<[^>]*/']
                );
                if ($valid->fails()) {
                    $isvalid = false;
                    $error_messages = preg_replace('/[0-9]+/', '', $valid->getMessageBag()->toArray()['json']);
                }
            }
        }
        return [$isvalid, $error_messages];
    }


    public
    function store(Request $request)
    {
        $request = $this->normalizeApiPayload($request);

        return app(ApiRefWriteWorkflowService::class)->store(
            $request,
            fn ($incomingRequest) => self::validateRequest($incomingRequest),
            fn ($incomingId, $mode) => $this->api_checkPermissions($incomingId, $mode),
            fn ($incomingRequest, $incomingRef) => $this->api_fillRef($incomingRequest, $incomingRef),
            fn ($incomingId) => $this->destroy($incomingId),
            fn ($incomingRequest, $incomingId) => self::api_addNamesAndUpdateName_Ref($incomingRequest, $incomingId),
            fn ($incomingRequest, $incomingRef) => RefController::checkIfPlaceCanBeReused($incomingRequest, $incomingRef),
            fn ($incomingRequest, $incomingRef) => RefController::saveOrUpdateGroups($incomingRequest, $incomingRef),
            fn ($incomingRequest, $incomingRef) => $this->api_storeKeywords($incomingRequest, $incomingRef),
            fn ($incomingRequest, $incomingId) => self::api_storeIdentifiers($incomingRequest, $incomingId),
            fn ($newIds) => RefController::removeUnusedNames($newIds),
            fn ($incomingRef) => $this->api_addInfo4Response($incomingRef),
            fn ($message, $error = '', $code = 500) => $this->sendError($message, $error, $code),
            fn ($result, $message = 'EODS', $code = 200) => $this->sendResponse($result, $message, $code)
        );
    }

    public
    function update(Request $request, $id)
    {
        $request = $this->normalizeApiPayload($request);

        return app(ApiRefWriteWorkflowService::class)->update(
            $request,
            $id,
            fn ($incomingRequest) => self::validateRequest($incomingRequest),
            fn ($incomingId, $mode) => $this->api_checkPermissions($incomingId, $mode),
            fn ($incomingRequest, $incomingRef, $update = false) => $this->api_fillRef($incomingRequest, $incomingRef, $update),
            fn ($incomingRequest, $incomingId) => self::api_addNamesAndUpdateName_Ref($incomingRequest, $incomingId),
            fn ($incomingRequest) => RefController::useGeoplace4Place($incomingRequest),
            fn ($incomingRequest, $incomingRef) => RefController::updateGeoPlace($incomingRequest, $incomingRef),
            fn ($incomingRequest, $incomingRef) => RefController::saveOrUpdateGroups($incomingRequest, $incomingRef),
            fn ($incomingRequest, $incomingRef) => $this->api_storeKeywords($incomingRequest, $incomingRef),
            fn ($incomingRequest, $incomingId) => self::api_storeIdentifiers($incomingRequest, $incomingId),
            fn ($incomingRef) => $this->api_addInfo4Response($incomingRef),
            fn ($message, $error = '', $code = 500) => $this->sendError($message, $error, $code),
            fn ($result, $message = 'EODS', $code = 200) => $this->sendResponse($result, $message, $code)
        );
    }

    public function patch(Request $request, $id)
    {
        $request = $this->normalizeApiPayload($request);
        $patchRequest = $request;
        $payload = $request->all();
        $shouldCreatePatchRequest = false;

        if (is_array($request->input('relNames')) && is_numeric($id)) {
            $mergedRelNames = app(ApiRefPreparationService::class)->mergeRelNamesForPatch($request, $id);
            if ($mergedRelNames !== []) {
                $payload['relNames'] = $mergedRelNames;
                $shouldCreatePatchRequest = true;
            }
        }

        if (is_array($request->input('relIdentifiers')) && is_numeric($id)) {
            $mergedRelIdentifiers = app(ApiRefPreparationService::class)->mergeRelIdentifiersForPatch($request, $id);
            if ($mergedRelIdentifiers !== []) {
                $payload['relIdentifiers'] = $mergedRelIdentifiers;
                $shouldCreatePatchRequest = true;
            }
        }

        if ($shouldCreatePatchRequest) {
            $patchRequest = $this->createJsonRequestFromArray($payload, 'PATCH');
        }

        return app(ApiRefWriteWorkflowService::class)->update(
            $patchRequest,
            $id,
            fn ($incomingRequest) => self::validateRequest($incomingRequest),
            fn ($incomingId, $mode) => $this->api_checkPermissions($incomingId, $mode),
            fn ($incomingRequest, $incomingRef, $update = false) => $this->api_fillRef($incomingRequest, $incomingRef, $update),
            fn ($incomingRequest, $incomingId) => self::api_addNamesAndUpdateName_Ref($incomingRequest, $incomingId),
            fn ($incomingRequest) => RefController::useGeoplace4Place($incomingRequest),
            fn ($incomingRequest, $incomingRef) => RefController::updateGeoPlace($incomingRequest, $incomingRef),
            fn ($incomingRequest, $incomingRef) => RefController::saveOrUpdateGroups($incomingRequest, $incomingRef),
            fn ($incomingRequest, $incomingRef) => $this->api_storeKeywords($incomingRequest, $incomingRef),
            fn ($incomingRequest, $incomingId) => self::api_storeIdentifiers($incomingRequest, $incomingId),
            fn ($incomingRef) => $this->api_addInfo4Response($incomingRef),
            fn ($message, $error = '', $code = 500) => $this->sendError($message, $error, $code),
            fn ($result, $message = 'EODS', $code = 200) => $this->sendResponse($result, $message, $code)
        );
    }

    public function batchUpdate(Request $request)
    {
        return app(ApiRefWriteWorkflowService::class)->batchUpdate(
            $request->input('refs'),
            fn (array $payload, $incomingId) => app(ApiRefWriteWorkflowService::class)->update(
                $this->createJsonRequestFromArray($payload),
                $incomingId,
                fn ($incomingRequest) => self::validateRequest($incomingRequest),
                fn ($validatedId, $mode) => $this->api_checkPermissions($validatedId, $mode),
                fn ($incomingRequest, $incomingRef, $update = false) => $this->api_fillRef($incomingRequest, $incomingRef, $update),
                fn ($incomingRequest, $validatedId) => self::api_addNamesAndUpdateName_Ref($incomingRequest, $validatedId),
                fn ($incomingRequest) => RefController::useGeoplace4Place($incomingRequest),
                fn ($incomingRequest, $incomingRef) => RefController::updateGeoPlace($incomingRequest, $incomingRef),
                fn ($incomingRequest, $incomingRef) => RefController::saveOrUpdateGroups($incomingRequest, $incomingRef),
                fn ($incomingRequest, $incomingRef) => $this->api_storeKeywords($incomingRequest, $incomingRef),
                fn ($incomingRequest, $validatedId) => self::api_storeIdentifiers($incomingRequest, $validatedId),
                fn ($incomingRef) => $this->api_addInfo4Response($incomingRef),
                fn ($message, $error = '', $code = 500) => $this->sendError($message, $error, $code),
                fn ($result, $message = 'EODS', $code = 200) => $this->sendResponse($result, $message, $code)
            ),
            fn ($message, $error = '', $code = 500) => $this->sendError($message, $error, $code),
            fn ($result, $message = 'EODS', $code = 200) => $this->sendResponse($result, $message, $code)
        );
    }

    public function batchPatch(Request $request)
    {
        return app(ApiRefWriteWorkflowService::class)->batchUpdate(
            $request->input('refs'),
            fn (array $payload, $incomingId) => $this->patch(
                $this->createJsonRequestFromArray($payload, 'PATCH'),
                $incomingId
            ),
            fn ($message, $error = '', $code = 500) => $this->sendError($message, $error, $code),
            fn ($result, $message = 'EODS', $code = 200) => $this->sendResponse($result, $message, $code),
            'Batch patch completed',
            'Batch patch item failed with an exception.'
        );
    }

    public
    function showTableStructure($table)
    {
        //token: update expiration Date
        if (AuthController::keepAlive(false) != true) {
            return $this->sendError('Error: Update expiration date token not possible', '', 403);
        }

        $error = 'Table not found';

        //DB::getSchemaBuilder()->getColumnListing($Place);
        $colums = Schema::getColumnListing($table);

        foreach ($colums as $colum) {
            if (!in_array($colum, $this->setVarExcluded())) {
                $result[] = $colum;
            }
        }

        if (isset($result) and count($result) > 0) {
            return $this->sendResponse($result, 'Structure table ' . $table, 200);
        } else {
            return $this->sendError($error, '', 404);
        }
    }

    /*private function rateLimit($userId, $role, $perMinute = 2){

        $attempts = RateLimiter::attempt(
            'send-message:'.$userId,
            $perMinute = $perMinute,
            function() use ($role,$userId,$perMinute) {
                if ($role == 'Admin'){
                    RateLimiter::clear('send-message:'. $userId);
                }
            }
        );

        $remaining = RateLimiter::remaining('send-message:'.$userId, $perMinute);

        if (RateLimiter::tooManyAttempts('send-message:'.$userId, $perMinute)) {
            $seconds = RateLimiter::availableIn('send-message:'.$userId);
            return 'Too many attempts. You may try again in '.$seconds.' seconds.';
        }

        return 200; //attempts free
    }*/

    public
    function listContentTable($table, Request $request)
    {

        if (isset($request->updatedAfter)) {
            $date = $request->updatedAfter;
        } else
            $date = '1800-01-01';

        //token: update expiration Date
        if (AuthController::keepAlive(false) != true) {
            return $this->sendError('Error: Update expiration date token not possible', '', 403);
        }

        $error = '';
        $content = null;

        if (strtolower($table) == 'status') {
            $model = 'Yarm\Yarm\Models\\' . ucfirst($table . 'e');
            $table = strtolower($table . 'es');
        } elseif (strtolower($table) == 'statuses') {
            $model = 'Yarm\Yarm\Models\\' . ucfirst('statuse');
        } else {
            $model = 'Yarm\Yarm\Models\\' . ucfirst(rtrim($table, 's'));
        }

        if (in_array($table, ['formats', 'genres', 'groups', 'identifier_types', 'roles', 'statuses', 'styles', 'types', 'keywords', 'places', 'names', 'licenses', 'languages'])) {
            if ($table == 'languages')
                $content = $model::select('id', 'name', 'code', 'updated_at')->where('updated_at', '>=', $date . ' 00:00:01')->get();
            elseif ($table == 'licenses')
                $content = $model::select('id', 'name', 'updated_at')->where('enabled', '=', true)->where('updated_at', '>=', $date . ' 00:00:01')->get();
            elseif ($table == 'keywords')
                $content = $model::select('id', 'name', 'translation', 'updated_at')->where('updated_at', '>=', $date . ' 00:00:01')->get();
            elseif ($table == 'places')
                $content = $model::select('id', 'name', 'country', 'longitude', 'latitude', 'updated_at')->where('updated_at', '>=', $date . ' 00:00:01')->get();
            elseif ($table == 'names')
                $content = $model::select('id', 'name', 'first_name', 'GND_id', 'ISNI_id', 'ORCID_id', 'VIAF_id', 'WIKIDATA_id', 'updated_at')->where('updated_at', '>=', $date . ' 00:00:01')->get();
            else
                $content = $model::select('id', 'name', 'updated_at')->where('enabled', '=', true)->where('updated_at', '>=', $date . ' 00:00:01')->get();

        } else
            $error = 'Table not found';


        if (isset($content)) {
            return $this->sendResponse($content, 'Content table ' . $table, 200);
        } else {
            return $this->sendError($error, '', 404);
        }

    }

    public static function checkRef($id)
    {
        $ref = Ref::find($id)->makeHidden(self::setVarExcluded());

        if ($ref === null) {
            return false;
        } else {
            return $ref;
        }
    }

    public static function getNameAuthor($ref)
    {
        if (isset($ref->RolesWithNames()['author'][0]['name'])) {
            $author = $ref->RolesWithNames()['author'][0]['name'];
        } else {
            $author = '';
        }
        return $author;
    }

    public static function checkFileAndType($request)
    {

        if ($request->file == null) return 'Not found';
        else {
            $allowedfileExtension = explode(',', config('yarm.upload_filetypes', "pdf,jpg,jpeg,png,docx,rtf,doc,txt,zip,xml,html,htm,mp3,mp4,mp2,wmv"));
            $extension = $request->file->getClientOriginalExtension();
            $check = in_array(strtolower($extension), $allowedfileExtension);
            if ($check) return $extension;
            else return 'Not allowed';
        }
    }

    public function fileUpload(Request $request)
    {
        //To check (without Authentification!)
        //curl -v -F filename=image.jpg -F refId=12345 -F upload=@"removed-folder\downloads\genesis4.jpg" http://localhost/api/fileUpload

        //check if Ref exists
        if (!isset($request->refId) or !is_numeric($request->refId) or Ref::find($request->refId) === null)
            return $this->sendError('Error getting ref', 'Missing refId or ref not found', 404);
        else {
            //check Permissions to upload
            list($data, $permission) = $this->api_checkPermissions($request->refId, 'update');
            if ($permission === false or config('yarm.upload_files') !== true)
                return $this->sendError('No permission', 'Method not allowed or missing permissions', 403);
        }

        //token: update expiration Date
        if (AuthController::keepAlive(false) != true) {
            return $this->sendError('Token unavailable', 'Update expiration date token not possible', 403);
        }

        //check if file existes and type is allowed
        $checkExtension = $this->checkFileAndType($request);
        if ($checkExtension == 'Not found')
            return $this->sendError('Error on upload', 'Missing File', 404);
        elseif ($checkExtension == 'Not allowed')
            return $this->sendError('Error on upload', 'Filetype not allowed. Upload restricted to: ' . config('yarm.upload_filetypes') . '.', 404);
        else
            $extension = $checkExtension;

        $refId = $request->refId;
        $author = $this->getNameAuthor($this->checkRef($request->refId));
        (isset($request->comment)) ? $comment = $request->comment : $comment = '';
        (isset($request->license)) ? $license = $request->license : $license = 1;
        (isset($request->ready4Phaedra)) ? $ready4Phaedra = (strtolower($request->ready4Phaedra) == "true" or strtolower($request->ready4Phaedra) == 1 or $request->ready4Phaedra === true) ? 1 : 0 : $ready4Phaedra = 0;

        //check if License is allowed; set to 1 if not allowed
        $licenses = License::where("enabled", "true")->pluck('id')->toArray();
        if (!in_array($license, $licenses))
            $license = 1;

        //check license if ready4phaedra == 1
        if ($ready4Phaedra == 1 and $license == 1)
            return $this->sendError('Error on upload', 'Missing license. If ready4phaidra = true, license can\'t be \'All rights reserved\'', 404);

        $newFile = new file;
        $newFile['ref_id'] = $request->refId;
        $newFile['comment'] = $comment;
        $newFile['r4phaidra'] = $ready4Phaedra;
        //Todo check if $license is validt (also by identifiers)
        $newFile['license_id'] = $license;

        try {
            $success = $newFile->save();
            $fileId = $newFile->id;
            if ($success) {
                $fileName = FileController::createFilename($author, $fileId, $refId, $extension);
                $newFile['name'] = $fileName;
                $newFile->timestamps = true;
                $saving_success = $newFile->save();
            }
        } catch
        (\Throwable $e) {
            return $this->sendError('Error on upload', 'Saving file in Filetable not possible.', 500);
        }

        if ($saving_success === true) {
            try {
                //save to storage
                FileController::addFileToStorage($request->file, $fileName, $fileId);
            } catch (\Throwable $e) {
                return $this->sendError('Error on upload', 'Impossible to save file to Storage.', 500);
            }
        }

        //add file to Elasticsearch
        if (ElasticsearchSupport::isAvailable()) {
            $errorEs = Null;
            try {
                //load roles to session if session key roles is no present!
                //Necessary if user store File to ES before sessions has key roles
                $sessionRoles = Role::roles();
                $errorEs = ElasticsearchController::storeFilesToElasticSearch($newFile);
                //Todo change ErrorMessages
                if ($errorEs !== Null) {
                    $details = is_array($errorEs) ? implode(' | ', array_map('strval', $errorEs)) : (string) $errorEs;
                    return $this->sendError('Error: Saving file to ES.', $details, 500);
                }
            } catch (\Throwable $e) {
                return $this->sendError('Error: Saving file to ES.', $e->getMessage(), 500);
            }
        }

        $result = [];
        foreach ($newFile->toArray() as $key => $item) {
            $protected = ['created_at', 'updated_at', 'readable', 'esearch', 'phaidra_status', 'phaidra_error', 'tei'];
            if (isset($item) and !in_array($key, $protected)) {
                $result[$key] = $item;
            }
        }


        return $this->sendResponse($result, 'File ' . $fileId . ' successfully uploaded to refId = ' . $request->refId, 200);
    }

    public function fileDelete(Request $request)
    {

        //token: update expiration Date
        if (AuthController::keepAlive(false) != true) {
            return $this->sendError('Token unavailable', 'Update expiration date token not possible', 403);
        }

        $file = null;

        if (!isset($request->fileId) and !isset($request->fileName)) {
            return $this->sendError('Error: File not found.', 'Missing name or id!', 404);
        }

        if (isset($request->fileId) && is_numeric($request->fileId)) {
            $file = File::where('id', $request->fileId)->first();
            if (isset($request->fileName) and $file->name !== $request->fileName) {
                return $this->sendError('File not found.', 'Filename not correct', 404);
            }
        } else {
            $file = File::where('name', $request->fileName)->first();
        }

        if ($file === null)
            return $this->sendError('File not found.', 'File not in table', 404);

        //check if Ref exists
        if (!isset($request->refId) or !is_numeric($request->refId) or Ref::find($request->refId) === null)
            return $this->sendError('Error: ref not found.', 'Ref (' . $request->refId . ') not found', 404);

        //check if ref has specific file
        if (Ref::find($request->refId)->files()->where('id', $file->id)->first() === null) {
            return $this->sendError('Wrong owner', 'File ' . $file->id . ' is not a file of ref ' . $request->refId . '', 404);
        } else {
            //check Permissions to upload
            list($data, $permission) = $this->api_checkPermissions($request->refId, 'update');
            if ($permission === false or config('yarm.upload_files') !== true)
                return $this->sendError('No permission', 'Method not allowed or missing permissions', 403);
        }

        try {
            //delete file from server!!
            $fileAndPath = FileController::getUploadsPath($file->name);
            try {
                FileController::uploadsStorage()->delete($fileAndPath);
            } catch (\Throwable $e) {
                return $this->sendError('Error: Could not delete File from Storage', [], 500);
            }

            if (config('bookshelf.bookshelf_present') == true) {
                try {
                    FileController::deleteFileFromShelf($file->id);
                } catch (\Throwable $e) {
                    return $this->sendError('Error updating bookshelf', 'Not possible to delete file form Bookshelf', 404);
                }
            }

            $file->delete($file->id);

        } catch (\Throwable $e) {
            return $this->sendError('Error: updating table', 'Not possible to delete file from table', 500);
        }

        $result = [];
        foreach ($file->toArray() as $key => $item) {
            $protected = ['created_at', 'updated_at', 'readable', 'esearch', 'phaidra_status', 'phaidra_error', 'tei'];
            if (isset($item) and !in_array($key, $protected)) {
                $result[$key] = $item;
            }
        }
        $result['es_cleanup'] = $this->api_deleteFromElasticsearchIfPresent(function () use ($file) {
            $Es_model = ElasticsearchSupport::model();
            if ($Es_model === null) {
                return;
            }
            $index = config('elasticsearch.default_index', 'refs');
            $Es_model->deleteId($index, $file->id);
        });


        return $this->sendResponse($result, 'File ' . $file->id . ' successfully deleted from ref with id = ' . $request->refId, 200);

    }

    public function DBNLCheckNameAndCreateLink(Request $request)
    {
        $valuesArray = json_decode($request->getContent(), true);
        $isni = $request->query('ISNI')
            ?? $request->query('ISN')
            ?? $request->input('ISNI')
            ?? $request->input('ISN')
            ?? (($valuesArray['ISNI'] ?? null) ?: ($valuesArray['ISN'] ?? null));

        if (empty($isni)) {
            return $this->sendError('Missing ISNI', 'Provide ISNI or ISN', 400);
        }

        $normalizedIsni = preg_replace('/\D+/', '', (string) $isni);

        $name = Name::where(function ($query) use ($isni, $normalizedIsni) {
            $query->whereRaw('TRIM(COALESCE(isni_id, "")) = ?', [$isni])
                ->orWhereRaw('TRIM(COALESCE(ISNI_id, "")) = ?', [$isni]);

            if ($normalizedIsni !== '') {
                $query->orWhereRaw('REPLACE(REPLACE(REPLACE(TRIM(COALESCE(isni_id, "")), " ", ""), "-", ""), CHAR(9), "") = ?', [$normalizedIsni])
                    ->orWhereRaw('REPLACE(REPLACE(REPLACE(TRIM(COALESCE(ISNI_id, "")), " ", ""), "-", ""), CHAR(9), "") = ?', [$normalizedIsni])
                    ->orWhereRaw('REPLACE(REPLACE(REPLACE(TRIM(COALESCE(isni_id, "")), " ", ""), "-", ""), CHAR(9), "") LIKE ?', ['%' . $normalizedIsni . '%'])
                    ->orWhereRaw('REPLACE(REPLACE(REPLACE(TRIM(COALESCE(ISNI_id, "")), " ", ""), "-", ""), CHAR(9), "") LIKE ?', ['%' . $normalizedIsni . '%']);
            }
        })
            ->first();

        if ($name === null) {
            return $this->sendError('Person not listed in DLBT', 'ISNI ' . $isni . ' not found', 404);
        }

        $refIds = Ref::whereHas('names', function ($query) use ($name) {
            $query->where('name_id', '=', $name->id);
        })
            ->where('primarytxt', '=', 'true')
            ->orderBy('year')
            ->orderBy('title')
            ->pluck('id')
            ->unique()
            ->values();

        if ($refIds->isEmpty()) {
            return $this->sendError('No translations found', 'No primary texts found for ISNI ' . $isni, 404);
        }

        $dbnlUrl = route('exports.dbnl', ['ISNI' => $isni]);

        return $this->sendResponse([
            'isni' => $isni,
            'name_id' => $name->id,
            'name' => trim((string) (($name->first_name ?? '') . ' ' . ($name->name ?? ''))),
            'translations_total' => $refIds->count(),
            'dbnl_url' => $dbnlUrl,
        ], 'DBNL export link created', 200);
    }

}
