<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yarm\Yarm\Models\Ref;

class ImportRefIdAllocator
{
    private const REFERENCE_COLUMNS = [
        'refs' => ['id'],
        'name_ref' => ['ref_id'],
        'keyword_ref' => ['ref_id'],
        'group_ref' => ['ref_id'],
        'identifiers' => ['ref_id'],
        'place_ref' => ['ref_id'],
        'files' => ['ref_id'],
        'dups' => ['ref_id'],
        'icontxt_failure_reviews' => ['ref_id'],
        'lod_container_ref' => ['ref_id'],
        'lod_publisher_ref' => ['ref_id'],
        'lod_ref_series' => ['ref_id'],
        'shelf_books' => ['ref_id'],
        'imports' => ['ref_id', 'parent_id'],
        'child_parent' => ['parent_id', 'child_pub_id', 'child_tr_id', 'child_adapt_id'],
    ];

    /**
     * Keep a newly imported reference away from dangling relationship rows.
     *
     * Some legacy databases do not enforce foreign keys on reference links.
     * After a reference is deleted, those links can survive and later attach
     * themselves to an unrelated record when its numeric ID is reused.
     */
    public function assignSafeId(Ref $ref): void
    {
        if ($ref->exists || $ref->getKey() !== null) {
            return;
        }

        $highestReferencedId = 0;

        foreach (self::REFERENCE_COLUMNS as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    continue;
                }

                $highestReferencedId = max(
                    $highestReferencedId,
                    (int) DB::table($table)->max($column)
                );
            }
        }

        $ref->setAttribute($ref->getKeyName(), $highestReferencedId + 1);
    }
}
