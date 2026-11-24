<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Http\Controllers\IdentifierController;
use Yarm\Yarm\Http\Controllers\RefController;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Place_ref;
use Yarm\Yarm\Models\Place;

class RefRelationPersistenceService
{
    public function saveOrUpdateGroups($request, $ref)
    {
        try {
            $ref->groups()->sync(array_values(array_filter(
                (array) $request->input('group_ids', []),
                static fn ($id): bool => $id !== null && $id !== ''
            )));
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage());
        }

        return true;
    }

    public function saveOrUpdateKeywords($request, $ref)
    {
        try {
            $ref->keywordItems()->sync(array_values(array_filter(
                (array) $request->input('keyword_ids', []),
                static fn ($id): bool => $id !== null && $id !== ''
            )));
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage());
        }

        return true;
    }

    public function updateGeoPlace($request, $ref)
    {
        try {
            $placeId = $this->validatedPlaceId($request->input('geo_place'));
            $originalPlaceId = $this->validatedPlaceId($request->input('geo_place_original_title'));
            DB::transaction(function () use ($request, $ref, $placeId, $originalPlaceId): void {
                DB::table('place_ref')->where('ref_id', $ref->id)->delete();
                if ($placeId !== null || $originalPlaceId !== null) {
                    $newPlaceRef = new Place_ref();
                    $newPlaceRef->ref_id = $ref->id;
                    $newPlaceRef->place_id = $placeId;
                    $newPlaceRef->place_original_id = $originalPlaceId;
                    $newPlaceRef->save();
                }
                RefController::checkIfPlaceCanBeReused($request, $ref);
            });
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage());
        }

        return true;
    }

    private function validatedPlaceId(mixed $value): ?int
    {
        if ($value === null || $value === '') return null;
        if (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            || !Place::query()->whereKey((int) $value)->exists()) {
            throw new RuntimeException('The selected map place does not exist.');
        }
        return (int) $value;
    }

    public function storeOrUpdateParentChild($request, $ref, $dupChecker = false)
    {
        if (config('yarm-core') != true && $dupChecker == false) {
            try {
                RefController::updateParentsAndChildren($request, $ref);
            } catch (\Throwable $e) {
                return back()->with('alert-danger', $e->getMessage());
            }
        }

        return true;
    }

    public function storeOrDeleteIdentifiers($request, $id)
    {
        try {
            if (($request->i_value !== null and $request->i_value[0] !== null)) {
                $result = IdentifierController::store($request, $id);
                if ($result instanceof \Symfony\Component\HttpFoundation\Response || $result === false) return $result;
            } else {
                IdentifierController::DeleteOldIdentifiers($id);
            }
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage());
        }

        return true;
    }

    public function storeOrDeleteFiles($request, $ref, $dupChecker = false)
    {
        if ((isset($request->files) && config('yarm.upload_files') == true) && $dupChecker == false) {
            try {
                if (count($request->files) !== 0) {
                    $result = FileController::store($request, $ref);
                    if ($result instanceof \Symfony\Component\HttpFoundation\Response || $result === false) return $result;
                } else {
                    $filesInTable = File::where('ref_id', '=', $ref['id'])->get();
                    if (count($filesInTable) == 1) {
                        if ($filesInTable->first()->id != $request->f_id[0]) {
                            FileController::deleteFileInTableAndStorage($filesInTable->first());
                        } else {
                            FileController::updateFileData($request, 0);
                        }
                    } elseif (count($filesInTable) > 1) {
                        foreach ($filesInTable as $fileData) {
                            if (is_array($request->f_id) && !in_array($fileData->id, $request->f_id)) {
                                FileController::deleteFileInTableAndStorage($fileData);
                            } else {
                                $offsetInRequest = array_search($fileData->id, $request->f_id);
                                FileController::updateFileData($request, $offsetInRequest);
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                return back()->with('alert-danger', $e->getMessage() . ' saving files');
            }
        }

        return true;
    }
}
