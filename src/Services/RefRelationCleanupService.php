<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yarm\Yarm\Models\Ref;

class RefRelationCleanupService
{
    private const REFERENCE_COLUMNS = [
        'name_ref' => ['ref_id'],
        'keyword_ref' => ['ref_id'],
        'group_ref' => ['ref_id'],
        'identifiers' => ['ref_id'],
        'place_ref' => ['ref_id'],
        'files' => ['ref_id'],
        'dups' => ['ref_id', 'dup_id'],
        'imports' => ['ref_id', 'parent_id'],
        'child_parent' => ['parent_id', 'child_pub_id', 'child_tr_id', 'child_adapt_id'],
    ];

    public function deleteFor(Ref $ref): void
    {
        $refId = (int) $ref->getKey();
        if ($refId <= 0) {
            return;
        }

        $referenceColumns = app(ExtensionRegistry::class)->apply('reference.columns', self::REFERENCE_COLUMNS);
        foreach ($referenceColumns as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $availableColumns = array_values(array_filter(
                $columns,
                static fn (string $column): bool => Schema::hasColumn($table, $column)
            ));
            if ($availableColumns === []) {
                continue;
            }

            DB::table($table)->where(function ($query) use ($availableColumns, $refId): void {
                foreach ($availableColumns as $index => $column) {
                    $index === 0
                        ? $query->where($column, $refId)
                        : $query->orWhere($column, $refId);
                }
            })->delete();
        }

    }
}
