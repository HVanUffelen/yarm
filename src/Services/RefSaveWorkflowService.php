<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Name_ref;
use Yarm\Yarm\Support\ElasticsearchSupport;

class RefSaveWorkflowService
{
    public function getAndSaveRef($request, $ref, callable $fillRef)
    {
        $ref = $fillRef($request, $ref);
        try {
            $success = $ref->save();
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage());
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
        if ($updateGeoPlaceResult != true) {
            return $updateGeoPlaceResult;
        }

        $updateGroups = $saveOrUpdateGroups($request, $ref);
        if ($updateGroups != true) {
            return $updateGroups;
        }

        $updateKeywords = $saveOrUpdateKeywords($request, $ref);
        if ($updateKeywords != true) {
            return $updateKeywords;
        }

        $storeOrUpdateParentChildResult = $storeOrUpdateParentChild($request, $ref, $dupChecker);
        if ($storeOrUpdateParentChildResult != true) {
            return $storeOrUpdateParentChildResult;
        }

        $storeOrDeleteFilesResult = $storeOrDeleteFiles($request, $ref, $dupChecker);
        if ($storeOrDeleteFilesResult != true) {
            return $storeOrDeleteFilesResult;
        }

        $storeOrDeleteIdentifiersResult = $storeOrDeleteIdentifiers($request, $id);
        if ($storeOrDeleteIdentifiersResult != true) {
            return $storeOrDeleteIdentifiersResult;
        }

        $ref = $ref->fresh();

        $elasticsearchWorkflow = ElasticsearchSupport::workflow();
        if ($elasticsearchWorkflow !== null) {
            try {
                $elasticsearchWorkflow->updateOrStoreRefDocument($ref);
            } catch (\Throwable $e) {
                return $e->getMessage();
            }
        }

        return [true, $ref];
    }
}
