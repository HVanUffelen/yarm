<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class DupMergeWorkflowService
{
    public function update(
        $id,
        $request,
        callable $findOrCreateRef,
        callable $checkPermission,
        callable $syncGroupIdsInRequest,
        callable $syncKeywordIdsInRequest,
        callable $getAndSaveRef,
        callable $savePartsOfRef,
        callable $storeDataToGroup,
        callable $removeUnusedNames,
        callable $syncWithOtherRef,
        callable $destroyRef
    ) {
        if (Session::has('kept_refs_dups_checker')) {
            Session::remove('kept_refs_dups_checker');
        }
        if (Session::has('updated_ref')) {
            Session::remove('updated_ref');
        }

        $ref2Id = $request['_ref2_id'];
        $request['dups_edit'] = true;

        $ref = $findOrCreateRef($request, $id);
        if ($ref === null) {
            return back()->with('alert-danger', 'ID ' . $id . ': ' . __('not found') . '!');
        }

        abort_if(!$checkPermission($ref), 403);

        $otherRef = \Yarm\Yarm\Models\Ref::findOrFail($ref2Id);
        abort_if(!$checkPermission($otherRef), 403);

        $saveBoth = isset($request['save_both']) && ($request['save_both'] == 'yes');

        $request = $syncGroupIdsInRequest($request, $ref->id, $ref2Id, $saveBoth);
        $request = $syncKeywordIdsInRequest($request, $ref->id, $ref2Id, $saveBoth);

        $savedRef = $getAndSaveRef($request, $ref);
        if (!is_array($savedRef)) {
            return $savedRef;
        }

        [$success, $ref, $request] = $savedRef;

        if ($success === true) {
            $savedParts = $savePartsOfRef($request, $ref, $id, true);
            if (!is_array($savedParts)) {
                return $savedParts;
            }

            $ref = $savedParts[1];
            $ref->hash = $ref->hash();
            $ref->save();

            $storeDataToGroup($ref);
            $removeUnusedNames($request->new_ids);

            if (!$saveBoth) {
                $syncResult = $syncWithOtherRef($ref, $ref2Id);
                if ($syncResult !== true) {
                    return $syncResult;
                }
                $destroyRef($ref2Id, true);
                $finalRef = $ref->fresh();
                app(ReferenceLifecycle::class)->merged($finalRef, (int) $ref2Id, Auth::id());
                app(ReferenceLifecycle::class)->persisted($finalRef, 'updated', 'duplicate-merge', actorId: Auth::id());
            }

            if ($saveBoth && !(isset($request['return_view']) && ($request['return_view'] == 'yes'))) {
                return json_encode('update_successful');
            }

            Session::put('kept_refs_dups_checker', [$ref->id, $ref2Id]);

            return redirect($request->pageUrl)
                ->with('alert-success', __('Changes successfully saved'));
        }

        return null;
    }
}
