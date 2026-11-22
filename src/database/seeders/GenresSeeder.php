<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class GenresSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Genre1 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Architecture',
            'enabled' => 'true',
            'dwcode' => 720,
        ]);
        $Genre2 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Arts',
            'enabled' => 'true',
            'dwcode' => 700,
        ]);
        $Genre3 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Biography',
            'enabled' => 'true',
            'dwcode' => 920,
        ]);
        $Genre4 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Chemistry',
            'enabled' => 'true',
            'dwcode' => 540,
        ]);
        $Genre5 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Child and Youth Literature',
            'enabled' => 'true',
            'dwcode' => 800,
        ]);
        $Genre6 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Drama',
            'enabled' => 'true',
            'dwcode' => 800,
        ]);
        $Genre7 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Economics',
            'enabled' => 'true',
            'dwcode' => 330,
        ]);
        $Genre8 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Essays',
            'enabled' => 'true',
            'dwcode' => 800,
        ]);
        $Genre9 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Geography',
            'enabled' => 'true',
            'dwcode' => 910,
        ]);
        $Genre10 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'History',
            'enabled' => 'true',
            'dwcode' => 900,
        ]);
        $Genre11 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Law',
            'enabled' => 'true',
            'dwcode' => 340,
        ]);
        $Genre12 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Life sciences',
            'enabled' => 'true',
            'dwcode' => 570,
        ]);
        $Genre13 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Linguistics',
            'enabled' => 'true',
            'dwcode' => 410,
        ]);
        $Genre14 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Manuscripts',
            'enabled' => 'false',
            'dwcode' => 90,
        ]);
        $Genre15 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Medicine',
            'enabled' => 'true',
            'dwcode' => 610,
        ]);
        $Genre16 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Music',
            'enabled' => 'true',
            'dwcode' => 780,
        ]);
        $Genre17 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'News media',
            'enabled' => 'true',
            'dwcode' => 70,
        ]);
        $Genre18 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Painting',
            'enabled' => 'true',
            'dwcode' => 750,
        ]);
        $Genre19 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Literary studies',
            'enabled' => 'true',
            'dwcode' => 800,
        ]);
        $Genre20 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Philosophy',
            'enabled' => 'true',
            'dwcode' => 100,
        ]);
        $Genre21 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Physics',
            'enabled' => 'true',
            'dwcode' => 530,
        ]);
        $Genre22 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Poetry',
            'enabled' => 'true',
            'dwcode' => 800,
        ]);
        $Genre23 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Political science',
            'enabled' => 'true',
            'dwcode' => 320,
        ]);
        $Genre25 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Practical life',
            'enabled' => 'true',
            'dwcode' => 640,
        ]);
        $Genre26 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Prose',
            'enabled' => 'true',
            'dwcode' => 803,
        ]);
        $Genre27 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Psychology',
            'enabled' => 'true',
            'dwcode' => 150,
        ]);
        $Genre28 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Religion',
            'enabled' => 'true',
            'dwcode' => 200,
        ]);
        $Genre29 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Science',
            'enabled' => 'true',
            'dwcode' => 500,
        ]);
        $Genre30 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Sculpture',
            'enabled' => 'true',
            'dwcode' => 730,
        ]);
        $Genre31 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Social sciences',
            'enabled' => 'true',
            'dwcode' => 300,
        ]);
        $Genre32 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Sports',
            'enabled' => 'true',
            'dwcode' => 790,
        ]);
        $Genre33 = $this->firstOrCreate(Yarm\Yarm\Models\Genre::class, [
            'name' => 'Technology',
            'enabled' => 'true',
            'dwcode' => 600,
        ]);
    }
}
