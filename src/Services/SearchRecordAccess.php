<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Yarm\Yarm\Models\Ref;

class SearchRecordAccess
{
    public function visibilityKey(Request $request): string
    {
        $query = $this->scopeRecords(Ref::query()->select('refs.id'), $request);
        return hash('sha256', serialize([$query->getConnection()->getName(), $query->toSql(), $query->getBindings()]));
    }

    public function filterRecords($records, Request $request)
    {
        $records = new \Illuminate\Database\Eloquent\Collection(collect($records)->all());
        $visible = [];
        foreach ($records->pluck('id')->unique()->chunk(500) as $ids) {
            foreach ($this->scopeRecords(Ref::query(), $request)->whereIn('refs.id', $ids)->pluck('refs.id') as $id) {
                $visible[(int) $id] = true;
            }
        }
        return $records->filter(fn ($record) => isset($visible[(int) $record->id]))->values();
    }

    public function scopeQuery($query, Request $request)
    {
        $visible = $this->scopeRecords(Ref::query()->select('refs.id'), $request);
        // Keep visibility independent of any top-level OR in the search query.
        return $query->joinSub($visible, 'search_record_access', fn ($join) =>
            $join->on('refs.id', '=', 'search_record_access.id'));
    }

    public function scopeRecords($query, Request $request)
    {
        $user = $request->user() ?? auth()->user();
        if (!$user || $user->isWebsite()) {
            $checked = app(ReferenceDataResolver::class)->statusId('Checked');
            $checked === null ? $query->whereRaw('1 = 0') : $query->where('refs.status_id', $checked);
        } elseif ($user->hasRole('Guest')) {
            $query->whereRaw('1 = 0');
        } elseif (!$user->isAdmin()) {
            $denied = app(ReferenceDataResolver::class)->statusId('Denied');
            if ($denied !== null) {
                $query->where(fn ($q) => $q->whereNull('refs.status_id')->orWhere('refs.status_id', '!=', $denied));
            }
        }

        $restriction = $request->hasSession() ? trim((string) $request->session()->get('restrict2usergroups', '')) : '';
        if ($restriction !== '') {
            $groups = array_map('trim', explode(',', $restriction));
            if (array_filter($groups, static fn ($id) => !ctype_digit($id) || (int) $id < 1)) {
                return $query->whereRaw('1 = 0');
            }
            $query->whereHas('groups', static fn ($q) => $q->whereIn('groups.id', $groups));
        }
        return $query;
    }
}
