<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\Auth;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Group_user;

class ApiRecordAccess
{
    public function scope($query)
    {
        $visible = $this->applyPermissions(Ref::query()->select('refs.id as api_allowed_ref_id'));
        $base = $query instanceof \Illuminate\Database\Eloquent\Builder ? $query->getQuery() : $query;
        if ($base->columns === null) $query->select('refs.*');
        return $query->joinSub($visible, 'api_record_access', fn ($join) =>
            $join->on('refs.id', '=', 'api_record_access.api_allowed_ref_id'));
    }

    private function applyPermissions($query)
    {
        $user = Auth::user();
        if (!$user || $user->isWebsite()) {
            $checked = app(ReferenceDataResolver::class)->statusId('Checked');
            return $checked === null ? $query->whereRaw('1 = 0') : $query->where('refs.status_id', $checked);
        }
        if ($user->hasRole('Guest')) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->can('edit-ref')) {
            return $user->isAdmin() || $user->hasRole('Editor (all records)') || $user->hasRole('Author/Editor (all records)')
                ? $query : $query->where('refs.user_id', $user->id);
        }
        if ($user->can('edit-only-own-ref')) {
            return $query->where('refs.user_id', $user->id);
        }
        if ($user->can('edit-only-group-ref')) {
            $groupIds = $user->groupsEnabled()->pluck('id')->all();
            $ownerIds = Group_user::whereIn('group_id', $groupIds)->pluck('user_id')->all();
            return $query->where(function ($q) use ($user, $groupIds, $ownerIds) {
                $q->where('refs.user_id', $user->id)->orWhere(function ($q) use ($groupIds, $ownerIds) {
                    $q->whereIn('refs.user_id', $ownerIds)->whereExists(function ($sub) use ($groupIds) {
                        $sub->selectRaw('1')->from('group_ref')->whereColumn('group_ref.ref_id', 'refs.id')->whereIn('group_ref.group_id', $groupIds);
                    });
                });
            });
        }
        return $query->whereRaw('1 = 0');
    }

    public function allows(Ref $ref): bool
    {
        return $this->scope(Ref::query())->where('refs.id', $ref->id)->exists();
    }
}
