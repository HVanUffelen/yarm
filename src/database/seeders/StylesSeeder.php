<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;

class StylesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Style1 = Yarm\Yarm\Models\Style::create([
            'name' => 'APA',
            'enabled' => 'false',
            'order' => 'A010',
        ]);
        $Style2 = Yarm\Yarm\Models\Style::create([
            'name' => 'AMA',
            'enabled' => 'false',
            'order' => 'A020',
        ]);
        $Style3 = Yarm\Yarm\Models\Style::create([
            'name' => 'MLA',
            'enabled' => 'false',
            'order' => 'A030',
        ]);
        $Style4 = Yarm\Yarm\Models\Style::create([
            'name' => 'Chicago',
            'enabled' => 'false',
            'order' => 'A070',
        ]);
        $Style5 = Yarm\Yarm\Models\Style::create([
            'name' => 'Harvard 1',
            'enabled' => 'false',
            'order' => 'A090',
        ]);
        $Style6 = Yarm\Yarm\Models\Style::create([
            'name' => 'Harvard 2',
            'enabled' => 'false',
            'order' => 'A093',
        ]);
        $Style7 = Yarm\Yarm\Models\Style::create([
            'name' => 'Harvard 3',
            'enabled' => 'false',
            'order' => 'A096',
        ]);
        $Style8 = Yarm\Yarm\Models\Style::create([
            'name' => 'Vancouver',
            'enabled' => 'false',
            'order' => 'A110',
        ]);
        $Style9 = Yarm\Yarm\Models\Style::create([
            'name' => 'Ann Glaciol',
            'enabled' => 'false',
            'order' => 'B010',
        ]);
        $Style10 = Yarm\Yarm\Models\Style::create([
            'name' => 'Deep Sea Res',
            'enabled' => 'false',
            'order' => 'B020',
        ]);
        $Style11 = Yarm\Yarm\Models\Style::create([
            'name' => 'J Glaciol',
            'enabled' => 'false',
            'order' => 'B030',
        ]);
        $Style12 = Yarm\Yarm\Models\Style::create([
            'name' => 'Mar Biol',
            'enabled' => 'false',
            'order' => 'B040',
        ]);
        $Style13 = Yarm\Yarm\Models\Style::create([
            'name' => 'MEPS',
            'enabled' => 'false',
            'order' => 'B050',
        ]);
        $Style14 = Yarm\Yarm\Models\Style::create([
            'name' => 'Polar Biol',
            'enabled' => 'false',
            'order' => 'B060',
        ]);
        $Style15 = Yarm\Yarm\Models\Style::create([
            'name' => 'Text Citation',
            'enabled' => 'false',
            'order' => 'C010',
        ]);
        $Style16 = Yarm\Yarm\Models\Style::create([
            'name' => 'YARM',
            'enabled' => 'true',
            'order' => 'C011',
        ]);
        $Style17 = Yarm\Yarm\Models\Style::create([
            'name' => 'ZOOTAXA',
            'enabled' => 'true',
            'order' => 'C012',
        ]);
        $Style18 = Yarm\Yarm\Models\Style::create([
            'name' => 'TIECK',
            'enabled' => 'true',
            'order' => 'C018',
        ]);
    }
}
