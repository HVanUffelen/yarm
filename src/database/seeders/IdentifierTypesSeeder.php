<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class IdentifierTypesSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $IdType1 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'PID',
            'enabled' => 'true',
        ]);
        $IdType2 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'PID-TEI XML',
            'enabled' => 'true',
        ]);
        $IdType3 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'DOI',
            'enabled' => 'true',
        ]);
        $IdType4 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'PI',
            'enabled' => 'true',
        ]);
        $IdType5 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'AC',
            'enabled' => 'true',
        ]);
        $IdType6 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'urn',
            'enabled' => 'true',
        ]);
        $IdType7 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'Handle',
            'enabled' => 'true',
        ]);
        $IdType8 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'nbn',
            'enabled' => 'true',
        ]);
        $IdType9 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'ISBN',
            'enabled' => 'true',
        ]);
        $IdType10 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'ISSN',
            'enabled' => 'true',
        ]);
        $IdType11 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'url',
            'enabled' => 'true',
        ]);
        $IdType12 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'oclc',
            'enabled' => 'true',
        ]);
        $IdType13 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'bnfcg',
            'enabled' => 'true',
        ]);
        $IdType14 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'hdl',
            'enabled' => 'true',
        ]);
        $IdType15 = $this->firstOrCreate(Yarm\Yarm\Models\Identifier_type::class, [
            'name' => 'worldcat',
            'enabled' => 'true',
        ]);

    }
}
