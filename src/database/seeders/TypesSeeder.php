<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;

class TypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Type1 = Yarm\Yarm\Models\Type::create([
            'name' => 'Abstract',
            'enabled' => 'false',
        ]);
        $Type2 = Yarm\Yarm\Models\Type::create([
            'name' => 'Artwork',
            'enabled' => 'true',
        ]);
        $Type3 = Yarm\Yarm\Models\Type::create([
            'name' => 'Audio Book',
            'enabled' => 'true',
        ]);
        $Type4 = Yarm\Yarm\Models\Type::create([
            'name' => 'Audio Play',
            'enabled' => 'true',
        ]);
        $Type5 = Yarm\Yarm\Models\Type::create([
            'name' => 'Book Chapter',
            'enabled' => 'true',
        ]);
        $Type6 = Yarm\Yarm\Models\Type::create([
            'name' => 'Book Whole',
            'enabled' => 'true',
        ]);
        $Type7 = Yarm\Yarm\Models\Type::create([
            'name' => 'Comic',
            'enabled' => 'true',
        ]);
        $Type8 = Yarm\Yarm\Models\Type::create([
            'name' => 'Composition',
            'enabled' => 'true',
        ]);
        $Type9 = Yarm\Yarm\Models\Type::create([
            'name' => 'Conference Article',
            'enabled' => 'false',
        ]);
        $Type10 = Yarm\Yarm\Models\Type::create([
            'name' => 'Conference Volume',
            'enabled' => 'false',
        ]);
        $Type11 = Yarm\Yarm\Models\Type::create([
            'name' => 'Dance',
            'enabled' => 'true',
        ]);
        $Type12 = Yarm\Yarm\Models\Type::create([
            'name' => 'Graphic Novel',
            'enabled' => 'true',
        ]);
        $Type13 = Yarm\Yarm\Models\Type::create([
            'name' => 'Journal',
            'enabled' => 'false',
        ]);
        $Type14 = Yarm\Yarm\Models\Type::create([
            'name' => 'Journal Article',
            'enabled' => 'true',
        ]);
        $Type15 = Yarm\Yarm\Models\Type::create([
            'name' => 'Journal Issue',
            'enabled' => 'true',
        ]);
        $Type16 = Yarm\Yarm\Models\Type::create([
            'name' => 'Magazine Article',
            'enabled' => 'false',
        ]);
        $Type17 = Yarm\Yarm\Models\Type::create([
            'name' => 'Manual',
            'enabled' => 'false',
        ]);
        $Type18 = Yarm\Yarm\Models\Type::create([
            'name' => 'Manuscript',
            'enabled' => 'true',
        ]);
        $Type19 = Yarm\Yarm\Models\Type::create([
            'name' => 'Map',
            'enabled' => 'false',
        ]);
        $Type20 = Yarm\Yarm\Models\Type::create([
            'name' => 'Miscellaneous',
            'enabled' => 'false',
        ]);
        $Type21 = Yarm\Yarm\Models\Type::create([
            'name' => 'Movie',
            'enabled' => 'true',
        ]);
        $Type22 = Yarm\Yarm\Models\Type::create([
            'name' => 'Musical',
            'enabled' => 'true',
        ]);
        $Type23 = Yarm\Yarm\Models\Type::create([
            'name' => 'Newspaper Article',
            'enabled' => 'true',
        ]);
        $Type24 = Yarm\Yarm\Models\Type::create([
            'name' => 'Opera',
            'enabled' => 'true',
        ]);
        $Type25 = Yarm\Yarm\Models\Type::create([
            'name' => 'Patent',
            'enabled' => 'false',
        ]);
        $Type26 = Yarm\Yarm\Models\Type::create([
            'name' => 'Radio',
            'enabled' => 'true',
        ]);
        $Type27 = Yarm\Yarm\Models\Type::create([
            'name' => 'Report',
            'enabled' => 'false',
        ]);
        $Type28 = Yarm\Yarm\Models\Type::create([
            'name' => 'Software',
            'enabled' => 'true',
        ]);
        $Type29 = Yarm\Yarm\Models\Type::create([
            'name' => 'Television',
            'enabled' => 'true',
        ]);
        $Type30 = Yarm\Yarm\Models\Type::create([
            'name' => 'Theater',
            'enabled' => 'false',
        ]);
        $Type31 = Yarm\Yarm\Models\Type::create([
            'name' => 'Website',
            'enabled' => 'true',
        ]);
    }
}
