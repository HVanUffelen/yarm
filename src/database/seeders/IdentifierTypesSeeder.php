<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;

class IdentifierTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $IdType1 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'PID',
            'enabled' => 'true',
        ]);
        $IdType2 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'PID-TEI XML',
            'enabled' => 'true',
        ]);
        $IdType3 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'DOI',
            'enabled' => 'true',
        ]);
        $IdType4 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'PI',
            'enabled' => 'true',
        ]);
        $IdType5 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'AC',
            'enabled' => 'true',
        ]);
        $IdType6 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'urn',
            'enabled' => 'true',
        ]);
        $IdType7 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'Handle',
            'enabled' => 'true',
        ]);
        $IdType8 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'nbn',
            'enabled' => 'true',
        ]);
        $IdType9 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'ISBN',
            'enabled' => 'true',
        ]);
        $IdType10 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'ISSN',
            'enabled' => 'true',
        ]);
        $IdType11 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'url',
            'enabled' => 'true',
        ]);
        $IdType12 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'oclc',
            'enabled' => 'true',
        ]);
        $IdType13 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'bnfcg',
            'enabled' => 'true',
        ]);
        $IdType14 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'hdl',
            'enabled' => 'true',
        ]);
        $IdType15 = Yarm\Yarm\Models\Identifier_type::create([
            'name' => 'worldcat',
            'enabled' => 'true',
        ]);

    }
}
