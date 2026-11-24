<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;
use Yarm\Yarm\Services\SearchFormPreparationService;

class SearchRefinementDefaultsTest extends TestCase
{
    public function test_empty_and_partial_sessions_have_complete_refinement_defaults(): void
    {
        $service = \Mockery::mock(SearchFormPreparationService::class)->makePartial();
        $service->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('makeArrayList')->andReturn([]);
        foreach ([[], ['field0' => ['title']], ['search_in' => 'refs'], ['field0' => []]] as $keys) {
            $request = new Request;
            $request->setLaravelSession($this->app['session.store']);
            $request->session()->put('searchKeys', $keys);
            $data = $service->buildSearchFormRefineData($request, 25);
            $this->assertSame('both', $data['library_value']);
            $this->assertSame('bibliography', $data['showas_value']);
            $this->assertSame(25, $data['pagination_value']);
            $this->assertSame([['field_value' => 'title', 'criterium_value' => 'like', 'search_value' => '']], $data['selector']);
        }
    }
}
