<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Ref;

class DupRequestSyncService
{
    public function syncGroupIDsInRequest($request, $refId, $ref2Id, $saveBoth = false)
    {
        $ref2Groups = Group::listGroups4Ref($ref2Id, 'id');
        $ref2Groups = ($ref2Groups == false) ? [] : explode(',', $ref2Groups);
        $ref1Groups = Group::listGroups4Ref($refId, 'id');
        $ref1Groups = ($ref1Groups == false) ? [] : explode(',', $ref1Groups);

        if ($saveBoth == false) {
            foreach ($ref2Groups as $groupId) {
                if (is_array($ref1Groups) && !in_array($groupId, $ref1Groups)) {
                    $ref1Groups[] = $groupId;
                }
            }
        }

        $request['group_ids'] = $ref1Groups;
        return $request;
    }

    public function syncKeywordIDsInRequest($request, $refId, $ref2Id, $saveBoth = false)
    {
        $ref1 = Ref::find($refId);
        $ref2 = Ref::find($ref2Id);

        $ref1Keywords = $ref1->keywordItems()->pluck('keyword_id')->toArray();
        $ref2Keywords = $ref2->keywordItems()->pluck('keyword_id')->toArray();

        if ($saveBoth == false) {
            foreach ($ref2Keywords as $keywordId) {
                if (is_array($ref1Keywords) && !in_array($keywordId, $ref1Keywords)) {
                    $ref1Keywords[] = $keywordId;
                }
            }
        }

        $request['keyword_ids'] = $ref1Keywords;
        return $request;
    }
}
