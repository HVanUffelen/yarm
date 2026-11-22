<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class StatusesSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Status1 = $this->firstOrCreate(Yarm\Yarm\Models\Statuse::class, [
            'name' => 'Checked',
            'enabled' => 'true',
        ]);
        $Status2 = $this->firstOrCreate(Yarm\Yarm\Models\Statuse::class, [
            'name' => 'Imported',
            'enabled' => 'true',
        ]);
        $Status3 = $this->firstOrCreate(Yarm\Yarm\Models\Statuse::class, [
            'name' => 'Denied',
            'enabled' => 'true',
        ]);
        $Status4 = $this->firstOrCreate(Yarm\Yarm\Models\Statuse::class, [
            'name' => 'Updated by importer',
            'enabled' => 'true',
        ]);
        $Status5 = $this->firstOrCreate(Yarm\Yarm\Models\Statuse::class, [
            'name' => 'Auto-checked',
            'enabled' => 'true',
        ]);

    }
}
