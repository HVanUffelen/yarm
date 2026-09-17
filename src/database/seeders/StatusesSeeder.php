<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;

class StatusesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Status1 = Yarm\Yarm\Models\Statuse::create([
            'name' => 'Checked',
            'enabled' => 'true',
        ]);
        $Status2 = Yarm\Yarm\Models\Statuse::create([
            'name' => 'Imported',
            'enabled' => 'true',
        ]);
        $Status3 = Yarm\Yarm\Models\Statuse::create([
            'name' => 'Denied',
            'enabled' => 'true',
        ]);
        $Status4 = Yarm\Yarm\Models\Statuse::create([
            'name' => 'Updated by importer',
            'enabled' => 'true',
        ]);
        $Status5 = Yarm\Yarm\Models\Statuse::create([
            'name' => 'Auto-checked',
            'enabled' => 'true',
        ]);

    }
}
