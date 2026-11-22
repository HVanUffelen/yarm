<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\AutocompleteController;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\PlaceSelectionResolver;
use Yarm\Yarm\Services\RefRelationPersistenceService;

class PlaceSelectionResolverTest extends TestCase
{
    use DatabaseTransactions;

    private const EXACT_ID = 997701;
    private const MAPPED_ID = 997702;
    private const REF_ID = 997703;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('place_ref')->where('ref_id', self::REF_ID)->delete();
        DB::table('refs')->where('id', self::REF_ID)->delete();
        DB::table('placerefs2geoplaces')->where('placeOriginal', 'Resolver Test City')->delete();
        DB::table('places')->whereIn('id', [self::EXACT_ID, self::MAPPED_ID])->delete();
        DB::table('places')->insert([
            ['id' => self::EXACT_ID, 'name' => 'Resolver Test City', 'country' => 'Correctland',
                'latitude' => 10.5, 'longitude' => 20.5, 'created_at' => now(), 'updated_at' => now()],
            ['id' => self::MAPPED_ID, 'name' => 'Wrong Legacy City', 'country' => 'Wrongland',
                'latitude' => 30.5, 'longitude' => 40.5, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('placerefs2geoplaces')->insert([
            'placeOriginal' => 'Resolver Test City', 'placeEnglish' => 'Wrong Legacy City',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_unique_exact_place_takes_precedence_over_wrong_legacy_mapping(): void
    {
        $resolved = app(PlaceSelectionResolver::class)->resolve('Resolver Test City');
        $this->assertNotNull($resolved);
        $this->assertSame(self::EXACT_ID, (int) $resolved->id);
    }

    public function test_legacy_mapping_is_used_only_when_no_exact_place_exists(): void
    {
        DB::table('placerefs2geoplaces')->insert([
            'placeOriginal' => 'Resolver Alias', 'placeEnglish' => 'Wrong Legacy City',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertSame(self::MAPPED_ID, (int) app(PlaceSelectionResolver::class)->resolve('Resolver Alias')->id);
    }

    public function test_conflicting_legacy_mappings_remain_unresolved(): void
    {
        DB::table('placerefs2geoplaces')->insert([
            ['placeOriginal' => 'Resolver Conflict', 'placeEnglish' => 'Resolver Test City',
                'created_at' => now(), 'updated_at' => now()],
            ['placeOriginal' => 'Resolver Conflict', 'placeEnglish' => 'Wrong Legacy City',
                'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->assertNull(app(PlaceSelectionResolver::class)->resolve('Resolver Conflict'));
    }

    public function test_invalid_submitted_target_does_not_remove_existing_relation(): void
    {
        DB::table('refs')->insert(['id' => self::REF_ID, 'user_id' => 1, 'modifier_id' => 1,
            'place' => 'Resolver Test City', 'created_at' => now(), 'updated_at' => now()]);
        $ref = Ref::query()->findOrFail(self::REF_ID);
        DB::table('place_ref')->insert(['ref_id' => self::REF_ID, 'place_id' => self::EXACT_ID,
            'created_at' => now(), 'updated_at' => now()]);

        $result = app(RefRelationPersistenceService::class)->updateGeoPlace(
            Request::create('/', 'POST', ['geo_place' => 999999999]), $ref
        );

        $this->assertNotTrue($result);
        $this->assertDatabaseHas('place_ref', ['ref_id' => self::REF_ID, 'place_id' => self::EXACT_ID]);
    }

    public function test_place_search_labels_include_disambiguating_geography(): void
    {
        $response = app(AutocompleteController::class)->placeSearch(Request::create('/', 'GET', ['q' => 'Resolver Test']));
        $item = collect($response->getData(true)['results'])->firstWhere('id', self::EXACT_ID);
        $this->assertSame('Resolver Test City — Correctland (10.5, 20.5)', $item['text']);
    }
}
