<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;

class GenresSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Genre1 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Architecture',
            'enabled' => 'true',
            'dwcode' => 720,
        ]);
        $Genre2 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Arts',
            'enabled' => 'true',
            'dwcode' => 700,
        ]);
        $Genre3 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Biography',
            'enabled' => 'true',
            'dwcode' => 920,
        ]);
        $Genre4 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Chemistry',
            'enabled' => 'true',
            'dwcode' => 540,
        ]);
        $Genre5 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Child and Youth Literature',
            'enabled' => 'true',
            'dwcode' => 800,
        ]);
        $Genre6 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Drama',
            'enabled' => 'true',
            'dwcode' => 800,
        ]);
        $Genre7 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Economics',
            'enabled' => 'true',
            'dwcode' => 330,
        ]);
        $Genre8 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Essays',
            'enabled' => 'true',
            'dwcode' => 800,
        ]);
        $Genre9 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Geography',
            'enabled' => 'true',
            'dwcode' => 910,
        ]);
        $Genre10 = Yarm\Yarm\Models\Genre::create([
            'name' => 'History',
            'enabled' => 'true',
            'dwcode' => 900,
        ]);
        $Genre11 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Law',
            'enabled' => 'true',
            'dwcode' => 340,
        ]);
        $Genre12 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Life sciences',
            'enabled' => 'true',
            'dwcode' => 570,
        ]);
        $Genre13 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Linguistics',
            'enabled' => 'true',
            'dwcode' => 410,
        ]);
        $Genre14 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Manuscripts',
            'enabled' => 'false',
            'dwcode' => 90,
        ]);
        $Genre15 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Medicine',
            'enabled' => 'true',
            'dwcode' => 610,
        ]);
        $Genre16 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Music',
            'enabled' => 'true',
            'dwcode' => 780,
        ]);
        $Genre17 = Yarm\Yarm\Models\Genre::create([
            'name' => 'News media',
            'enabled' => 'true',
            'dwcode' => 70,
        ]);
        $Genre18 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Painting',
            'enabled' => 'true',
            'dwcode' => 750,
        ]);
        $Genre19 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Literary studies',
            'enabled' => 'true',
            'dwcode' => 800,
        ]);
        $Genre20 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Philosophy',
            'enabled' => 'true',
            'dwcode' => 100,
        ]);
        $Genre21 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Physics',
            'enabled' => 'true',
            'dwcode' => 530,
        ]);
        $Genre22 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Poetry',
            'enabled' => 'true',
            'dwcode' => 800,
        ]);
        $Genre23 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Political science',
            'enabled' => 'true',
            'dwcode' => 320,
        ]);
        $Genre24 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Practical life',
            'enabled' => 'true',
            'dwcode' => 570,
        ]);
        $Genre25 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Practical life',
            'enabled' => 'true',
            'dwcode' => 640,
        ]);
        $Genre26 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Prose',
            'enabled' => 'true',
            'dwcode' => 803,
        ]);
        $Genre27 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Psychology',
            'enabled' => 'true',
            'dwcode' => 150,
        ]);
        $Genre28 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Religion',
            'enabled' => 'true',
            'dwcode' => 200,
        ]);
        $Genre29 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Science',
            'enabled' => 'true',
            'dwcode' => 500,
        ]);
        $Genre30 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Sculpture',
            'enabled' => 'true',
            'dwcode' => 730,
        ]);
        $Genre31 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Social sciences',
            'enabled' => 'true',
            'dwcode' => 300,
        ]);
        $Genre32 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Sports',
            'enabled' => 'true',
            'dwcode' => 790,
        ]);
        $Genre33 = Yarm\Yarm\Models\Genre::create([
            'name' => 'Technology',
            'enabled' => 'true',
            'dwcode' => 600,
        ]);
    }
}
