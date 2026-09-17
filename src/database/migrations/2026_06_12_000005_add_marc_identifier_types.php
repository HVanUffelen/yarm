<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $identifierTypes = [
        'bnfcg',
        'hdl',
        'worldcat',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('identifier_types')) {
            return;
        }

        foreach ($this->identifierTypes as $name) {
            if (DB::table('identifier_types')->where('name', $name)->exists()) {
                DB::table('identifier_types')
                    ->where('name', $name)
                    ->update([
                        'enabled' => 'true',
                        'updated_at' => now(),
                    ]);

                continue;
            }

            DB::table('identifier_types')->insert([
                'name' => $name,
                'enabled' => 'true',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('identifier_types')) {
            return;
        }

        DB::table('identifier_types')
            ->whereIn('name', $this->identifierTypes)
            ->delete();
    }
};
