<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class YarmDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserRolesSeeder::class);
        $this->call(IdentifierTypesSeeder::class);
        $this->call(LanguagesSeeder::class);
        $this->call(StatusesSeeder::class);
        $this->call(StylesSeeder::class);
        $this->call(TypesSeeder::class);
        $this->call(FormatsSeeder::class);
        $this->call(GenresSeeder::class);
        $this->call(GroupsSeeder::class);
        $this->call(RolesSeeder::class);
        $this->call(PlacesSeeder::class);
        $this->call(LicensesSeeder::class);
    }
}
