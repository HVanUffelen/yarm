<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('statuses')) {
            return;
        }

        if (DB::table('statuses')->where('name', 'Auto-checked')->exists()) {
            DB::table('statuses')
                ->where('name', 'Auto-checked')
                ->update([
                    'name' => 'Auto-checked',
                    'enabled' => 'true',
                    'updated_at' => now(),
                ]);

            return;
        }

        DB::table('statuses')->insert([
            'name' => 'Auto-checked',
            'enabled' => 'true',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('statuses')) {
            return;
        }

        DB::table('statuses')
            ->where('name', 'Auto-checked')
            ->delete();
    }
};
