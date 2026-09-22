<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Http\Controllers\IdentifierController;
use Yarm\Yarm\Http\Controllers\RefController;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Place_ref;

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
            $ref->places()->pluck('place_id');
            $ref->placesOriginal()->pluck('place_original_id');

            $ref->places()->detach();

            if (isset($request->geo_place) || isset($request->geo_place_original_title)) {
                $newPlaceRef = new Place_ref();
                $newPlaceRef->ref_id = $ref->id;
                if (isset($request->geo_place)) {
                    $newPlaceRef->place_id = $request->geo_place;
                }
                if (isset($request->geo_place_original_title)) {
                    $newPlaceRef->place_original_id = $request->geo_place_original_title;
                }
                $newPlaceRef->save();
            }

            try {
                RefController::checkIfPlaceCanBeReused($request, $ref);
            } catch (\Throwable $e) {
                return back()->with('alert-danger', $e->getMessage());
            }
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage());
        }

        return true;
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
                IdentifierController::store($request);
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
                    FileController::store($request, $ref);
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
