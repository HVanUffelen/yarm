<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Name_ref;
use Yarm\Yarm\Contracts\SearchIndex;

class RefSaveWorkflowService
{
    public function getAndSaveRef($request, $ref, callable $fillRef)
    {
        $ref = $fillRef($request, $ref);
        try {
            $success = $ref->save();
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('alert-danger', __('Unable to save the record. Please try again.'));
        }

        return [$success, $ref, $request];
    }

    public function savePartsOfRef(
        $request,
        $ref,
        $id,
        bool $dupChecker,
        callable $addNamesAndUpdateNameRef,
        callable $useGeoplaceForPlace,
        callable $updateGeoPlace,
        callable $saveOrUpdateGroups,
        callable $saveOrUpdateKeywords,
        callable $storeOrUpdateParentChild,
        callable $storeOrDeleteFiles,
        callable $storeOrDeleteIdentifiers
    ) {
        try {
            $nameIds = $ref->names->pluck('id');
            $ref->names()->detach();
            $addNamesAndUpdateNameRef($request, $ref->id);
            foreach ($nameIds as $nameId) {
                if (count(Name_ref::where('name_id', '=', $nameId)->pluck('id')) == 0) {
                    Name::destroy($nameId);
                }
            }
        } catch (\Throwable $e) {
            return $e->getMessage() . ' save parts ref';
        }

        $useGeoplaceForPlace($request);

        $updateGeoPlaceResult = $updateGeoPlace($request, $ref);
        if ($updateGeoPlaceResult !== true) {
            return $updateGeoPlaceResult;
        }

        $updateGroups = $saveOrUpdateGroups($request, $ref);
        if ($updateGroups !== true) {
            return $updateGroups;
        }

        $updateKeywords = $saveOrUpdateKeywords($request, $ref);
        if ($updateKeywords !== true) {
            return $updateKeywords;
        }

        $storeOrUpdateParentChildResult = $storeOrUpdateParentChild($request, $ref, $dupChecker);
        if ($storeOrUpdateParentChildResult !== true) {
            return $storeOrUpdateParentChildResult;
        }

        $storeOrDeleteFilesResult = $storeOrDeleteFiles($request, $ref, $dupChecker);
        if ($storeOrDeleteFilesResult !== true) {
            return $storeOrDeleteFilesResult;
        }

        $storeOrDeleteIdentifiersResult = $storeOrDeleteIdentifiers($request, $ref->id);
        if ($storeOrDeleteIdentifiersResult !== true) {
            return $storeOrDeleteIdentifiersResult;
        }

        $ref = $ref->fresh();

        $searchIndex = app(SearchIndex::class);
        if ($searchIndex->available()) {
            try {
                $searchIndex->indexReference($ref);
            } catch (\Throwable $e) {
                return $e->getMessage();
            }
        }

        return [true, $ref];
    }
}
