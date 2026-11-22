<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Yarm\Yarm\Http\Controllers\Api\AuthController;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Name_ref;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Contracts\SearchIndex;

class ApiRefWriteWorkflowService
{
    protected function keepAlive(): bool
    {
        return AuthController::keepAlive(false) === true;
    }

    protected function saveFinalReference(Ref $ref): Ref
    {
        $ref->hash = $ref->hash();
        $ref->save();

        return $ref->fresh();
    }

    private function normalizeBatchItemResponse($response, int $index, $id): array
    {
        if ($response instanceof JsonResponse) {
            $body = $response->getData(true);
            $status = $response->getStatusCode();

            return [
                'index' => $index,
                'id' => $id,
                'success' => $status < 400,
                'status' => $status,
                'response' => $body,
            ];
        }

        return [
            'index' => $index,
            'id' => $id,
            'success' => false,
            'status' => 500,
            'response' => [
                'status' => 500,
                'message' => 'Unexpected batch update response.',
            ],
        ];
    }

    private function elasticsearchErrorMessage(\Throwable $e): string
    {
        $message = trim($e->getMessage());

        return $message === '' ? 'Unknown Elasticsearch error.' : $message;
    }

    private function elasticsearchSuccessStatus(): array
    {
        if (app(SearchIndex::class)->available()) {
            return [
                'status' => 'indexed',
                'error' => null,
            ];
        }

        return [
            'status' => 'skipped',
            'error' => null,
        ];
    }

    public function store(
        Request $request,
        callable $validateRequest,
        callable $checkPermissions,
        callable $fillRef,
        callable $destroyRef,
        callable $addNamesAndUpdateNameRef,
        callable $checkIfPlaceCanBeReused,
        callable $saveOrUpdateGroups,
        callable $storeKeywords,
        callable $storeIdentifiers,
        callable $removeUnusedNames,
        callable $addInfoForResponse,
        callable $sendError,
        callable $sendResponse
    ) {
        [$isvalid, $error] = $validateRequest($request);
        if ($isvalid !== true) {
            return $sendError('Error: Invalid values in Request', $error, 422);
        }

        [, $permission] = $checkPermissions(0, 'store');
        if ($permission === false) {
            return $sendError('Error: Method not allowed, no permissions', '', 403);
        }

        if (!$this->keepAlive()) {
            return $sendError('Error: Update expiration date token not possible', '', 403);
        }

        $request->validate(['title' => 'required|string', 'year' => 'required', 'type_id' => 'required|integer|min:1']);

        $ref = new Ref();
        $ref['user_id'] = Auth::id();
        $ref = $fillRef($request, $ref);

        if ($ref == false) {
            return $sendError('Error on saving ref', "Fields 'type_id', 'title', 'year' can't be null'", 422);
        }

        try {
            $success = $ref->save();
            $request->lastRefId = $ref->id;
        } catch (\Throwable $e) {
            $destroyRef($ref->id);
            return $sendError('Error on saving ref', '', 500);
        }

        foreach ($ref->toArray() as $key => $value) {
            if (!is_numeric($value) and isset($value)) {
                $valid = Validator::make([$key => $value], [$key => 'not_regex:/<[^>]*/']);
                if ($valid->fails()) {
                }
            }
        }

        if ($success === true) {
            $esUpdate = $this->elasticsearchSuccessStatus();
            try {
                $result = $addNamesAndUpdateNameRef($request, $ref->id);
                if ($result !== true) {
                    $destroyRef($ref->id);
                    return $sendError('Save / update names: Error', $result, 500);
                }
            } catch (\Throwable $e) {
                $destroyRef($ref->id);
                return $sendError('Save / update names: Error', '', 500);
            }

            try {
                $checkIfPlaceCanBeReused($request, $ref);
            } catch (\Throwable $e) {
                $destroyRef($ref->id);
                return $sendError('Check places: Error', '', 500);
            }

            try {
                if ($request['relGroups']) {
                    $request['group_ids'] = $request['relGroups'];
                }
                $sg = $saveOrUpdateGroups($request, $ref);
                if ($sg !== true) {
                    $destroyRef($ref->id);
                    return $sendError('Save groups', 'Impossible to save group', 500);
                }
            } catch (\Throwable $e) {
                $destroyRef($ref->id);
                return $sendError('Sav groups', 'Impossible to save group', 500);
            }

            try {
                $result = true;
                if (!empty($request->relKeywords)) {
                    $result = $storeKeywords($request, $ref);
                }
                if ($result !== true) {
                    $destroyRef($ref->id);
                    return $sendError('Save / Update keywords: missing values?', '', 500);
                }
            } catch (\Throwable $e) {
                $destroyRef($ref->id);
                return $sendError('Save / Update keywords: Error', '', 500);
            }

            try {
                if (!empty($request->relIdentifiers)) {
                    $storeIdentifiers($request, $ref->id);
                }
            } catch (\Throwable $e) {
                $destroyRef($ref->id);
                return $sendError('Save / Update identifiers: Error', '', 500);
            }

            try {
                $removeUnusedNames($request->new_ids);
            } catch (\Throwable $e) {
                $destroyRef($ref->id);
                return $sendError('Remove unused Names: Error', '', 500);
            }

            $searchIndex = app(SearchIndex::class);
            if ($searchIndex->available()) {
                try {
                    $searchIndex->indexReference($ref);
                } catch (\Throwable $e) {
                    $destroyRef($ref->id);
                    return $sendError('Store Data in Elasticsearch: Error', $this->elasticsearchErrorMessage($e), 500);
                }
            }

            $ref = $this->saveFinalReference($ref);
            app(ReferenceLifecycle::class)->persisted($ref, 'created', 'api', actorId: Auth::id());
            $ref = Ref::find($ref->id)->makeHidden(ApiRefControllerState::excluded());
            $ref = $addInfoForResponse($ref);
            $ref->es_update = $esUpdate;
            return $sendResponse($ref, 'EODS', 200);
        }

        return null;
    }

    public function update(
        Request $request,
        $id,
        callable $validateRequest,
        callable $checkPermissions,
        callable $fillRef,
        callable $addNamesAndUpdateNameRef,
        callable $useGeoplaceForPlace,
        callable $updateGeoPlace,
        callable $saveOrUpdateGroups,
        callable $storeKeywords,
        callable $storeIdentifiers,
        callable $addInfoForResponse,
        callable $sendError,
        callable $sendResponse
    ) {
        [$isvalid, $error] = $validateRequest($request);
        if ($isvalid !== true) {
            return $sendError('Error: Invalid values', $error, 422);
        }

        Validator::make(['id' => $id], ['id' => 'required|integer|min:1'])->validate();

        [, $permission] = $checkPermissions($id, 'update');
        if ($permission === false) {
            return $sendError('Error: Method not allowed, no permissions', '', 403);
        }

        if (!$this->keepAlive()) {
            return $sendError('Error: Update expiration date token not possible', '', 403);
        }

        $ref = Ref::find($id)?->makeHidden(ApiRefControllerState::excluded());
        if ($ref === null) {
            return $sendError('Error: Ref not found.', [], 404);
        }

        $ref = $fillRef($request, $ref, true);
        if ($ref == false) {
            return $sendError('Error on saving ref', "Fields 'type_id', 'title', 'year' can't be null", 422);
        }

        if (isset($request->relNames)) {
            try {
                $nameIds = $ref->names->pluck('id');
                $ref->names()->detach();
                $addNamesAndUpdateNameRef($request, $id);
                foreach ($nameIds as $nameId) {
                    if (count(Name_ref::where('name_id', '=', $nameId)->pluck('id')) == 0) {
                        Name::destroy($nameId);
                    }
                }
            } catch (\Throwable $e) {
                return $sendError('Save parts ref: Error', '', 500);
            }
        }

        try {
            $useGeoplaceForPlace($request);
            $updateGeoPlace($request, $ref);
        } catch (\Throwable $e) {
            return $sendError('Update places/geo_places: Error', '', 500);
        }

        if (isset($request->relGroups)) {
            if ($request['relGroups']) {
                $request['group_ids'] = $request['relGroups'];
            }
            try {
                $sg = $saveOrUpdateGroups($request, $ref);
                if ($sg !== true) {
                    return $sendError('Update groups', 'Saving group', 500);
                }
            } catch (\Throwable $e) {
                return $sendError('Update groups: Error', '', 500);
            }
        }

        try {
            if (isset($request->relKeywords)) {
                $result = $storeKeywords($request, $ref);
                if ($result !== true) {
                    return $sendError('Save / Update keywords: Error (missing values?)', '', 500);
                }
            }
        } catch (\Throwable $e) {
            return $sendError('Save / Update keywords: Error', '', 500);
        }

        if (isset($request->relIdentifiers)) {
            try {
                $result = $storeIdentifiers($request, $ref->id);
                if ($result !== true) {
                    return $sendError($result, '', 500);
                }
            } catch (\Throwable $e) {
                return $sendError('Update identifiers: Error', '', 500);
            }
        }

        $searchIndex = app(SearchIndex::class);
        if ($searchIndex->available()) {
            try {
                $searchIndex->indexReference($ref);
            } catch (\Throwable $e) {
                return $sendError('Update Data in Elasticsearch: Error', $this->elasticsearchErrorMessage($e), 500);
            }
        }

        $esUpdate = $this->elasticsearchSuccessStatus();

        try {
            $ref = $this->saveFinalReference($ref);
            $origin = (string) $request->attributes->get('yarm_lifecycle_origin', 'api');
            app(ReferenceLifecycle::class)->persisted($ref, 'updated', $origin, actorId: Auth::id());
            $ref = $addInfoForResponse($ref);
            $ref->es_update = $esUpdate;
            return $sendResponse($ref, $ref->id . ' Updated', 200);
        } catch (\Throwable $e) {
            return $sendError('Save ref - Error: ', '', 500);
        }
    }

    public function batchUpdate(
        $refs,
        callable $updateSingle,
        callable $sendError,
        callable $sendResponse,
        string $completionMessage = 'Batch update completed',
        string $itemFailureMessage = 'Batch update item failed with an exception.'
    ) {
        if (!is_array($refs) || $refs === []) {
            return $sendError('Error: Invalid batch payload', "Field 'refs' must be a non-empty array.", 400);
        }

        $results = [];
        $updated = 0;
        $failed = 0;

        foreach ($refs as $index => $refPayload) {
            if (!is_array($refPayload)) {
                $results[] = [
                    'index' => $index,
                    'id' => null,
                    'success' => false,
                    'status' => 422,
                    'response' => [
                        'status' => 422,
                        'message' => 'Error: Invalid batch item',
                        'Error' => 'Each batch item must be an object.',
                    ],
                ];
                $failed++;
                continue;
            }

            $id = $refPayload['id'] ?? null;
            if (Validator::make(['id' => $id], ['id' => 'required|integer|min:1'])->fails()) {
                $results[] = [
                    'index' => $index,
                    'id' => $id,
                    'success' => false,
                    'status' => 422,
                    'response' => [
                        'status' => 422,
                        'message' => 'Error: Invalid batch item',
                        'Error' => "Each batch item must include a positive integer 'id'.",
                    ],
                ];
                $failed++;
                continue;
            }

            unset($refPayload['id']);

            try {
                $result = $this->normalizeBatchItemResponse($updateSingle($refPayload, $id), $index, $id);
            } catch (\Illuminate\Validation\ValidationException $e) {
                $result = [
                    'index' => $index, 'id' => $id, 'success' => false, 'status' => 422,
                    'response' => ['status' => 422, 'message' => 'Invalid batch item.', 'errors' => $e->errors()],
                ];
            } catch (\Throwable $e) {
                report($e);
                $result = [
                    'index' => $index,
                    'id' => $id,
                    'success' => false,
                    'status' => 500,
                    'response' => [
                        'status' => 500,
                        'message' => $itemFailureMessage,
                    ],
                ];
            }

            if ($result['success']) {
                $updated++;
            } else {
                $failed++;
            }

            $results[] = $result;
        }

        $status = $failed > 0 ? 207 : 200;

        return $sendResponse([
            'updated' => $updated,
            'failed' => $failed,
            'results' => $results,
        ], $completionMessage, $status);
    }
}

class ApiRefControllerState
{
    public static function excluded(): array
    {
        return ['hash', 'updated_at', 'created_at', 'version', 'no_dups'];
    }
}
