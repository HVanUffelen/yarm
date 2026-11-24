<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Services\PlaceCountryResolver;
use Yarm\Yarm\Services\PublicationCountryResolver;

class PlaceCountryResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertTrue(DB::connection()->getDatabaseName() === 'testing'
            || (DB::connection()->getDriverName() === 'sqlite'
                && DB::connection()->getDatabaseName() === database_path('database.sqlite')));
        DB::beginTransaction();
        app()->instance(ExtensionRegistry::class, new ExtensionRegistry);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_a_place_result_distinguishes_missing_and_conflicting_country_evidence(): void
    {
        $place = Place::create(['name' => 'General country test place', 'country' => null]);
        $resolver = new PlaceCountryResolver;
        $result = $resolver->resolve($place);
        $this->assertSame('missing', $result['status']);
        $this->assertSame('country_not_recorded', $result['reason']);
        $this->assertSame([$place->id], $result['place_ids']);
        $place->country = 'Netherlands';
        $result = $resolver->resolve($place);
        $this->assertSame('resolved', $result['status']);
        $this->assertSame(['netherlands'], $result['countries']);
        $this->assertSame('Netherlands', $result['source_country']);
        app(ExtensionRegistry::class)->filter('place.country-tokens', fn ($tokens) => array_merge($tokens, ['Belgium']));
        $result = $resolver->resolve($place);
        $this->assertSame('ambiguous', $result['status']);
        $this->assertSame(['netherlands', 'belgium'], $result['countries']);
    }

    public function test_exact_name_lookup_retains_all_candidates_and_explains_unknown_names(): void
    {
        $resolver = new PlaceCountryResolver;
        $this->assertSame('place_not_supplied', $resolver->resolveName('')['reason']);
        $this->assertSame('place_not_found', $resolver->resolveName('Unknown general country test')['reason']);
        $one = Place::create(['name' => 'Shared country test name', 'country' => 'Belgium']);
        $two = Place::create(['name' => 'Shared country test name', 'country' => 'Netherlands']);
        $result = $resolver->resolveName($one->name);
        $this->assertSame('ambiguous', $result['status']);
        $this->assertEqualsCanonicalizing([$one->id, $two->id], $result['place_ids']);
        $this->assertCount(2, $result['components']);
        $this->assertSame('exact_name', $result['basis']);
    }

    public function test_partial_publication_results_keep_known_evidence_but_do_not_select_a_partial_country(): void
    {
        $place = Place::create(['name' => 'Known general country place', 'country' => 'Belgium']);
        $ref = new Ref;
        $ref->place = $place->name.' / Unknown general country place';
        $result = app(PlaceCountryResolver::class)->resolvePublication($ref);
        $this->assertSame('missing', $result['status']);
        $this->assertSame(['belgium'], $result['countries']);
        $this->assertSame('place_not_found', $result['components'][1]['reason']);
        $this->assertSame('Unknown general country place', $result['components'][1]['source']);
        $this->assertSame([], app(PublicationCountryResolver::class)->countries($ref));
        $other = Place::create(['name' => 'Other general country place', 'country' => 'Netherlands']);
        $ref->place = $place->name.' / '.$other->name;
        $result = app(PlaceCountryResolver::class)->resolvePublication($ref);
        $this->assertSame('resolved', $result['status']);
        $this->assertSame(['belgium', 'netherlands'], $result['countries']);
        $this->assertSame($result['countries'], app(PublicationCountryResolver::class)->countries($ref));
    }

    public function test_selected_publication_links_and_legacy_country_extensions_remain_usable(): void
    {
        $selected = Place::create(['name' => 'Selected general country place', 'country' => 'Belgium']);
        $original = Place::create(['name' => 'Original general country place', 'country' => 'Netherlands']);
        $ref = new Ref;
        $ref->place = 'Unmatched printed place';
        $ref->setRelation('places', collect([$selected]));
        $ref->setRelation('placesOriginal', collect([$original]));
        $resolver = new PlaceCountryResolver;
        $result = $resolver->resolvePublication($ref);
        $this->assertSame('publication_place_links', $result['basis']);
        $this->assertSame(['belgium'], $result['countries']);
        $this->assertSame([$selected->id], $result['place_ids']);
        app(ExtensionRegistry::class)->filter('import.place-country-tokens', fn ($tokens) => ['BE']);
        $this->assertSame(['be'], $resolver->resolvePublication($ref)['countries']);
    }
}
