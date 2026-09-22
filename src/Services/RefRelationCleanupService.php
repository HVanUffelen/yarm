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
        'icontxt_failure_reviews' => ['ref_id'],
        'icontxt_reception_source_audits' => ['used_in_ref_id'],
        'icontxt_reception_source_rights_rules' => ['used_in_ref_id', 'source_ref_id'],
        'lod_container_ref' => ['ref_id'],
        'lod_publisher_ref' => ['ref_id'],
        'lod_ref_series' => ['ref_id'],
        'shelf_books' => ['ref_id'],
        'imports' => ['ref_id', 'parent_id'],
        'child_parent' => ['parent_id', 'child_pub_id', 'child_tr_id', 'child_adapt_id'],
    ];

    public function deleteFor(Ref $ref): void
    {
        $refId = (int) $ref->getKey();
        if ($refId <= 0) {
            return;
        }

        foreach (self::REFERENCE_COLUMNS as $table => $columns) {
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

        if (Schema::hasTable('comments')
            && Schema::hasColumn('comments', 'commentable_id')
            && Schema::hasColumn('comments', 'commentable_type')) {
            DB::table('comments')
                ->where('commentable_type', Ref::class)
                ->where('commentable_id', (string) $refId)
                ->delete();
        }
    }
}
