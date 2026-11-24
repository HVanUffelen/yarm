<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Http\Controllers\RefController;

class PersonWriteAccess
{
    public function authorizeExisting(Name $name, Request $request): void
    {
        $connection = $name->getConnection();
        $ids = $connection->table('name_ref')->where('name_id', $name->id)
            ->lockForUpdate()->pluck('ref_id')->unique()->values()->all();
        if ($ids === []) return;
        $refs = Ref::on($name->getConnectionName())->whereIn('id', $ids)->lockForUpdate()->get();
        abort_unless($refs->count() === count($ids), 403);
        foreach ($refs as $ref) {
            abort_unless(RefController::checkIfUserHasPermissionForID(
                $ref, 'update-ref', 'update-only-own-ref', 'update-only-group-ref'
            ), 403);
        }
        $restriction = $request->hasSession() ? trim((string) $request->session()->get('restrict2usergroups', '')) : '';
        if ($restriction !== '') {
            $groups = array_map('trim', explode(',', $restriction));
            abort_if((bool) array_filter($groups, fn ($id) => !ctype_digit($id) || (int) $id < 1), 403);
            $visible = $connection->table('group_ref')->whereIn('ref_id', $ids)->whereIn('group_id', $groups)
                ->distinct()->pluck('ref_id')->all();
            abort_unless(count($visible) === count($ids), 403);
        }
    }
}
