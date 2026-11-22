<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class StylesSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Style1 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'APA',
            'enabled' => 'false',
            'order' => 'A010',
        ]);
        $Style2 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'AMA',
            'enabled' => 'false',
            'order' => 'A020',
        ]);
        $Style3 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'MLA',
            'enabled' => 'false',
            'order' => 'A030',
        ]);
        $Style4 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'Chicago',
            'enabled' => 'false',
            'order' => 'A070',
        ]);
        $Style5 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'Harvard 1',
            'enabled' => 'false',
            'order' => 'A090',
        ]);
        $Style6 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'Harvard 2',
            'enabled' => 'false',
            'order' => 'A093',
        ]);
        $Style7 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'Harvard 3',
            'enabled' => 'false',
            'order' => 'A096',
        ]);
        $Style8 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'Vancouver',
            'enabled' => 'false',
            'order' => 'A110',
        ]);
        $Style9 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'Ann Glaciol',
            'enabled' => 'false',
            'order' => 'B010',
        ]);
        $Style10 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'Deep Sea Res',
            'enabled' => 'false',
            'order' => 'B020',
        ]);
        $Style11 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'J Glaciol',
            'enabled' => 'false',
            'order' => 'B030',
        ]);
        $Style12 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'Mar Biol',
            'enabled' => 'false',
            'order' => 'B040',
        ]);
        $Style13 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'MEPS',
            'enabled' => 'false',
            'order' => 'B050',
        ]);
        $Style14 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'Polar Biol',
            'enabled' => 'false',
            'order' => 'B060',
        ]);
        $Style15 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'Text Citation',
            'enabled' => 'false',
            'order' => 'C010',
        ]);
        $Style16 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'YARM',
            'enabled' => 'true',
            'order' => 'C011',
        ]);
        $Style17 = $this->firstOrCreate(Yarm\Yarm\Models\Style::class, [
            'name' => 'ZOOTAXA',
            'enabled' => 'true',
            'order' => 'C012',
        ]);
    }
}
