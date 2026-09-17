<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;

class GroupsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Group1 = Yarm\Yarm\Models\Group::create([
            'name' => 'YARM',
            'enabled' => 'true',
        ]);

    }
}
