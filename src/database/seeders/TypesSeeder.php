<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class TypesSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Type1 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Abstract',
            'enabled' => 'false',
        ]);
        $Type2 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Artwork',
            'enabled' => 'true',
        ]);
        $Type3 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Audio Book',
            'enabled' => 'true',
        ]);
        $Type4 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Audio Play',
            'enabled' => 'true',
        ]);
        $Type5 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Book Chapter',
            'enabled' => 'true',
        ]);
        $Type6 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Book Whole',
            'enabled' => 'true',
        ]);
        $Type7 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Comic',
            'enabled' => 'true',
        ]);
        $Type8 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Composition',
            'enabled' => 'true',
        ]);
        $Type9 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Conference Article',
            'enabled' => 'false',
        ]);
        $Type10 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Conference Volume',
            'enabled' => 'false',
        ]);
        $Type11 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Dance',
            'enabled' => 'true',
        ]);
        $Type12 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Graphic Novel',
            'enabled' => 'true',
        ]);
        $Type13 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Journal',
            'enabled' => 'false',
        ]);
        $Type14 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Journal Article',
            'enabled' => 'true',
        ]);
        $Type15 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Journal Issue',
            'enabled' => 'true',
        ]);
        $Type16 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Magazine Article',
            'enabled' => 'false',
        ]);
        $Type17 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Manual',
            'enabled' => 'false',
        ]);
        $Type18 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Manuscript',
            'enabled' => 'true',
        ]);
        $Type19 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Map',
            'enabled' => 'false',
        ]);
        $Type20 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Miscellaneous',
            'enabled' => 'false',
        ]);
        $Type21 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Movie',
            'enabled' => 'true',
        ]);
        $Type22 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Musical',
            'enabled' => 'true',
        ]);
        $Type23 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Newspaper Article',
            'enabled' => 'true',
        ]);
        $Type24 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Opera',
            'enabled' => 'true',
        ]);
        $Type25 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Patent',
            'enabled' => 'false',
        ]);
        $Type26 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Radio',
            'enabled' => 'true',
        ]);
        $Type27 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Report',
            'enabled' => 'false',
        ]);
        $Type28 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Software',
            'enabled' => 'true',
        ]);
        $Type29 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Television',
            'enabled' => 'true',
        ]);
        $Type30 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => 'Theater',
            'enabled' => 'false',
        ]);
        $webTypeName = !Yarm\Yarm\Models\Type::where('name', 'Webpage')->exists()
            && Yarm\Yarm\Models\Type::where('name', 'Website')->exists() ? 'Website' : 'Webpage';
        $Type31 = $this->firstOrCreate(Yarm\Yarm\Models\Type::class, [
            'name' => $webTypeName,
            'enabled' => 'true',
        ]);
    }
}
