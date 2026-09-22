<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yarm\Yarm\Models\Ref;

class RefIdAllocator
{
    private const REFERENCE_COLUMNS = [
        'refs' => ['id'],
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

    /**
     * Keep every new reference away from dangling relationship rows.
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

        if (Schema::hasTable('comments')
            && Schema::hasColumn('comments', 'commentable_id')
            && Schema::hasColumn('comments', 'commentable_type')) {
            $highestReferencedId = max(
                $highestReferencedId,
                (int) DB::table('comments')
                    ->where('commentable_type', Ref::class)
                    ->max('commentable_id')
            );
        }

        if ($this->databaseAutoIncrementIsAlreadySafe($ref, $highestReferencedId)) {
            return;
        }

        $ref->setAttribute($ref->getKeyName(), $highestReferencedId + 1);
    }

    private function databaseAutoIncrementIsAlreadySafe(Ref $ref, int $highestReferencedId): bool
    {
        $connection = $ref->getConnection();
        if ($connection->getDriverName() !== 'mysql') {
            return false;
        }

        $table = $connection->table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', $connection->getDatabaseName())
            ->where('TABLE_NAME', $ref->getTable())
            ->first(['AUTO_INCREMENT']);

        return (int) ($table->AUTO_INCREMENT ?? 0) > $highestReferencedId;
    }
}
