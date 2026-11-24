<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ImportTranslationGroupService;

class ImportTranslationCountryGroupTest extends TestCase
{
    public function test_country_rules_preserve_baseline_and_ignore_original_publication_place(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertTrue(DB::connection()->getDatabaseName() === 'testing'
            || (DB::connection()->getDriverName() === 'sqlite'
                && DB::connection()->getDatabaseName() === database_path('database.sqlite')));
        DB::beginTransaction();
        try {
            config(['yarm-import.translation_groups.sources.CountryTest' => [
                '*' => 'Baseline',
                'publication_country_fallback' => 'PL',
                'publication_countries' => [
                    'BE' => ['group' => 'PLbe', 'countries' => ['Belgium', 'BE']],
                    'NL' => ['group' => 'PLnl', 'countries' => ['Netherlands', 'NL']],
                ],
            ]]);
            $service = new ImportTranslationGroupService;
            Place::firstOrCreate(['name' => 'Country rule Dutch city', 'country' => 'Netherlands']);
            Place::firstOrCreate(['name' => 'Country rule Belgian city', 'country' => 'Belgium']);
            $ref = new Ref;
            $ref->place = 'Country rule Dutch city';
            $ref->place_original_title = 'Country rule Belgian city';
            $this->assertSame(['Baseline', 'PLnl'], $service->groupNamesForRef($ref, 'CountryTest'));
            $ref->place = 'Country rule Belgian city';
            $this->assertSame(['Baseline', 'PLbe'], $service->groupNamesForRef($ref, 'CountryTest'));
            $ref->place = 'Unknown publication place';
            $this->assertSame(['Baseline', 'PL'], $service->groupNamesForRef($ref, 'CountryTest'));
            $place = new Place(['name' => 'Country rule fixture city', 'country' => 'Belgium']);
            $place->saveOrFail();
            $ref->place = $place->name;
            $this->assertSame(['Baseline', 'PLbe'], $service->groupNamesForRef($ref, 'CountryTest'));
            $ref->place = 'Country rule Dutch city / Country rule Belgian city';
            $this->assertSame(['Baseline', 'PLbe', 'PLnl'], $service->groupNamesForRef($ref, 'CountryTest'));
            Place::create(['name' => 'Country rule ambiguous city', 'country' => 'Belgium']);
            Place::create(['name' => 'Country rule ambiguous city', 'country' => 'Netherlands']);
            $ref->place = 'Country rule ambiguous city';
            $this->assertSame(['Baseline', 'PL'], $service->groupNamesForRef($ref, 'CountryTest'));
            $ref->place = '';
            $this->assertSame(['Baseline', 'PL'], $service->groupNamesForRef($ref, 'CountryTest'));
        } finally {
            DB::rollBack();
        }
    }
}
