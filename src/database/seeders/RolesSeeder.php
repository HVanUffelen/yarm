<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;

class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Role1 = Yarm\Yarm\Models\Role::create([
            'name' => 'actor',
            'enabled' => 'true',
        ]);
        $Role2 = Yarm\Yarm\Models\Role::create([
            'name' => 'author',
            'enabled' => 'true',
        ]);
        $Role3 = Yarm\Yarm\Models\Role::create([
            'name' => 'choreographer',
            'enabled' => 'true',
        ]);
        $Role4 = Yarm\Yarm\Models\Role::create([
            'name' => 'composer',
            'enabled' => 'true',
        ]);
        $Role5 = Yarm\Yarm\Models\Role::create([
            'name' => 'corporate',
            'enabled' => 'true',
        ]);
        $Role6 = Yarm\Yarm\Models\Role::create([
            'name' => 'director',
            'enabled' => 'true',
        ]);
        $Role7 = Yarm\Yarm\Models\Role::create([
            'name' => 'editor',
            'enabled' => 'true',
        ]);
        $Role8 = Yarm\Yarm\Models\Role::create([
            'name' => 'illustrator',
            'enabled' => 'true',
        ]);
        $Role9 = Yarm\Yarm\Models\Role::create([
            'name' => 'preface_postface',
            'enabled' => 'true',
        ]);
        $Role10 = Yarm\Yarm\Models\Role::create([
            'name' => 'producer',
            'enabled' => 'true',
        ]);
        $Role11 = Yarm\Yarm\Models\Role::create([
            'name' => 'translator',
            'enabled' => 'true',
        ]);
        $Role12 = Yarm\Yarm\Models\Role::create([
            'name' => 'txtwriter',
            'enabled' => 'true',
        ]);
        $Role13 = Yarm\Yarm\Models\Role::create([
            'name' => 'contributor',
            'enabled' => 'true',
        ]);
    }
}
