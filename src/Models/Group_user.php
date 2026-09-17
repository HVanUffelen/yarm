<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

class Group_user extends Pivot
{
    public $incrementing = true;
    public $timestamps = true;

    public static function listPreselectedGroup($userId)
    {
        $Standard = config('yarm.standard_group', 'YARM');
        $preselectedGroup = Auth()->User()?->preselectedGroup();

        if ($preselectedGroup === null) {
            return $Standard;
        } else {
            return $preselectedGroup->name .' (ID = ' . $preselectedGroup->id . ')';
        }
    }

    public static function preselectedGroup($userId)
    {
        //Todo errorhandling - no group is standard!!!
        $group = self::where('user_id', '=', $userId)
            ->where('preselected', '=', 'true')
            ->first();
        return $group;
    }

    public static function groupId($userId)
    {

        $groupID = self::where('user_id', '=', $userId)
            ->where('preselected', '=', 'true')
            ->pluck('group_id')
            ->first();
        if (isset($groupID)) {
            return $groupID;
        } else {
            return 1;
        }

    }

    public static function groupIds()
    {
        //return Option::where('user_id', '=', $this->id)->pluck('user_groups');
            return self::where('user_id', '=', Auth()->user()->id)->distinct()->pluck('group_id');
    }

    public static function groupIds4User($id)
    {
        //return Option::where('user_id', '=', $this->id)->pluck('user_groups');
        return self::where('user_id', '=', $id)->distinct()->pluck('group_id');
    }

    public static function userIdsInGroups($groupIds)
    {
        //$userGroups = Group_user::where('user_id','=',Auth()->user()->id)->groupby('group_id')->pluck('group_id')->toArray();
        $userIds = self::whereIn('group_id', $groupIds)->groupby('user_id')->pluck('user_id')->toArray();

        if (!isset($userIds)) // no users with this group!!
            return false;
        else
            return $userIds;
    }

}
