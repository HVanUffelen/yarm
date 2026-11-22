<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class GroupsSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Group1 = $this->firstOrCreate(Yarm\Yarm\Models\Group::class, [
            'name' => 'YARM',
            'enabled' => 'true',
        ]);

    }
}
