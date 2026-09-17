<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Yarm\Yarm\Services\ReferenceDataCache;

class Group extends Model
{
    protected $fillable = ['name', 'enabled'];

    protected static function booted()
    {
        static::saved(function () {
            ReferenceDataCache::clearGroups();
        });

        static::deleted(function () {
            ReferenceDataCache::clearGroups();
        });
    }

    public static function listGroups4ref($id, $item='name')
    {
        $groupIds = Group_ref::where('ref_id', '=', $id)->pluck('group_id');
        if (count($groupIds) > 0) {
            $groupNames = [];
            foreach ($groupIds as $groupId) {
                $groupNames[] = Group::where('id', '=', $groupId)->pluck($item)->first();
            }
            asort($groupNames);
            return implode(", ", $groupNames);
        } else
            return false;
    }

    public static function listGroups4user($showId = false)
    {
        $groups = Auth()->user()?->groupsEnabled();
        $groupList = [];
        if (isset($groups)) {
            foreach ($groups as $group) {
                if ($showId == false)
                    $groupList[$group->id] = $group->name;
                else
                    $groupList[$group->id] = $group->id;
            }
        }
        asort($groupList);
        return $groupList;
    }
}
