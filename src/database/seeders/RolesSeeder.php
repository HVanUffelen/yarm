<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class RolesSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $Role1 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'actor',
            'enabled' => 'true',
        ]);
        $Role2 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'author',
            'enabled' => 'true',
        ]);
        $Role3 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'choreographer',
            'enabled' => 'true',
        ]);
        $Role4 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'composer',
            'enabled' => 'true',
        ]);
        $Role5 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'corporate',
            'enabled' => 'true',
        ]);
        $Role6 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'director',
            'enabled' => 'true',
        ]);
        $Role7 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'editor',
            'enabled' => 'true',
        ]);
        $Role8 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'illustrator',
            'enabled' => 'true',
        ]);
        $Role9 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'preface_postface',
            'enabled' => 'true',
        ]);
        $Role10 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'producer',
            'enabled' => 'true',
        ]);
        $Role11 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'translator',
            'enabled' => 'true',
        ]);
        $Role12 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'txtwriter',
            'enabled' => 'true',
        ]);
        $Role13 = $this->firstOrCreate(Yarm\Yarm\Models\Role::class, [
            'name' => 'contributor',
            'enabled' => 'true',
        ]);
    }
}
