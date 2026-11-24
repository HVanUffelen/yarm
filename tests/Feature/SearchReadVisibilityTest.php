<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Services\ReferenceDataCache;
use Yarm\Yarm\Services\ReferenceDataResolver;
use Yarm\Yarm\Services\SearchWorkflowService;
use Yarm\Yarm\Services\SearchRecordAccess;
use Yarm\Yarm\Services\DistinctRefPaginator;
use Yarm\Yarm\Services\ExportQueryWorkflowService;
use Yarm\Yarm\Services\ExportRequestWorkflowService;
use Yarm\Yarm\Models\Ref;

class SearchReadVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'search_read_visibility', 'database.connections.search_read_visibility' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ], 'yarm.groups' => true, 'yarm.standard_sort_order' => 'title,title,title,title,title']);
        Schema::create('refs', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->integer('user_id'); $t->integer('status_id')->nullable();
            $t->string('primarytxt')->default('true');
        });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('enabled'); });
        Schema::create('options', function (Blueprint $t) { $t->id(); $t->integer('user_id'); $t->integer('max_elastic'); });
        Schema::create('groups', fn (Blueprint $t) => $t->id());
        Schema::create('group_ref', function (Blueprint $t) { $t->integer('ref_id'); $t->integer('group_id'); });
        DB::table('groups')->insert([['id' => 10], ['id' => 20]]);
        foreach ([1 => 1, 2 => 2, 3 => 3, 4 => null, 5 => 1] as $id => $status) {
            DB::table('refs')->insert(['id' => $id, 'title' => 'Record '.$id, 'user_id' => 2, 'status_id' => $status]);
            DB::table('group_ref')->insert(['ref_id' => $id, 'group_id' => $id === 5 ? 20 : 10]);
        }
        ReferenceDataCache::clearRoles();
        $resolver = \Mockery::mock(ReferenceDataResolver::class);
        $resolver->shouldReceive('statusId')->with('Checked')->andReturn(1);
        $resolver->shouldReceive('statusId')->with('Denied')->andReturn(3);
        $this->app->instance(ReferenceDataResolver::class, $resolver);
    }

    private function login(string $role): void
    {
        $user = (new User)->forceFill(['id' => 1, 'enabled' => 'true']);
        $user->setRelation('roles', collect([(new Roles4user)->forceFill(['role' => $role])]));
        $user->setRelation('options', null);
        $this->actingAs($user);
    }

    private function request(array $input = []): Request
    {
        $request = new Request($input + ['library' => 'both', 'pagination' => 10, 'sort1' => 'title']);
        $request->setLaravelSession(app('session')->driver());
        $request->setUserResolver(fn () => auth()->user());
        return $request;
    }

    public function test_exact_id_search_cannot_escape_session_group_restrictions(): void
    {
        $this->login('Website');
        $request = $this->request(['search0' => ['5']]);
        $request->session()->put('restrict2usergroups', '10');
        $method = new \ReflectionMethod(SearchWorkflowService::class, 'runSimpleExactIdSearch');
        $rows = $method->invoke(new SearchWorkflowService, $request);
        $this->assertSame(0, $rows->total());
        $this->assertCount(0, $rows);
    }

    public function test_selected_website_export_filters_status_and_current_session_group(): void
    {
        $this->login('Website');
        $request = $this->request(['selected' => 'checked', 'type' => 'All',
            'chkbox0' => 1, 'chkbox1' => 2, 'chkbox2' => 3, 'chkbox3' => 4, 'chkbox4' => 5]);
        $request->session()->put('restrict2usergroups', '10');
        $method = new \ReflectionMethod(ExportController::class, 'showSelectedData');
        $rows = $method->invoke(new ExportController, $request);
        $this->assertSame([1], $rows->pluck('id')->all());
    }

    public function test_selected_author_export_reads_other_owners_but_excludes_denied(): void
    {
        $this->login('Author/Editor (own records)');
        $request = $this->request(['selected' => 'checked', 'type' => 'All',
            'chkbox0' => 1, 'chkbox1' => 2, 'chkbox2' => 3, 'chkbox3' => 4, 'chkbox4' => 5]);
        $method = new \ReflectionMethod(ExportController::class, 'showSelectedData');
        $rows = $method->invoke(new ExportController, $request);
        $this->assertSame([1, 2, 4, 5], $rows->pluck('id')->all());
    }

    public function test_or_queries_and_distinct_counts_cannot_escape_visibility(): void
    {
        $this->login('Website');
        $request = $this->request();
        $request->session()->put('restrict2usergroups', '10');
        $query = Ref::query()->select('refs.*')->where('refs.id', 1)->orWhereIn('refs.id', [2, 3, 4, 5]);
        $page = DistinctRefPaginator::paginate((new SearchRecordAccess)->scopeQuery($query, $request), 10, 'page', 1);
        $this->assertSame(1, $page->total());
        $this->assertSame([1], $page->pluck('id')->all());
        $request->session()->put('restrict2usergroups', '10,invalid');
        $this->assertSame(0, (new SearchRecordAccess)->scopeQuery(Ref::query(), $request)->count());
    }

    public function test_admin_and_guest_keep_their_status_visibility_and_session_limits(): void
    {
        $request = $this->request();
        $policy = new SearchRecordAccess;
        $this->login('Admin');
        $this->assertSame(5, $policy->scopeQuery(Ref::query(), $request)->count());
        $request->session()->put('restrict2usergroups', '10');
        $this->assertSame(4, $policy->scopeQuery(Ref::query(), $request)->count());
        $this->login('Guest');
        $this->assertSame(0, $policy->scopeQuery(Ref::query(), $request)->count());
    }

    public function test_stored_search_export_rechecks_current_group_instead_of_cached_ids(): void
    {
        $this->login('Website');
        $request = $this->request(['view_export' => 'Export']);
        $request->session()->put('searchKeys', ['search_in' => 'text', 'field0' => ['title'],
            'criterium0' => ['LIKE'], 'search0' => ['Record'], 'library' => 'both']);
        $request->session()->put('restrict2usergroups', '10');
        $rows = (new ExportQueryWorkflowService)->exportDataSearchRequest($request, [], '',
            fn () => [[1, 2, 3, 4, 5], 'text']);
        $this->assertSame([1], $rows->pluck('id')->all());
    }

    public function test_direct_web_export_search_preserves_cross_owner_read_access(): void
    {
        $this->login('Author/Editor (own records)');
        $request = $this->request(['view_export' => 'Export', 'search_in' => 'refs',
            'field0' => ['id'], 'criterium0' => ['>'], 'search0' => ['0']]);
        $rows = (new ExportRequestWorkflowService)->exportDataApiRequest($request, [], '');
        $this->assertSame([1, 2, 4, 5], $rows->pluck('id')->all());
    }

    public function test_full_text_search_counts_and_rows_exclude_nonvisible_index_hits(): void
    {
        $this->login('Website');
        $request = $this->request(['search_in' => 'text', 'field0' => ['title'],
            'criterium0' => ['LIKE'], 'search0' => ['Record']]);
        $request->session()->put('restrict2usergroups', '10');
        $index = \Mockery::mock(\Yarm\Yarm\Contracts\SearchIndex::class);
        $index->shouldReceive('available')->andReturnTrue();
        $index->shouldReceive('search')->once()->andReturn([1, 2, 3, 4, 5]);
        $this->app->instance(\Yarm\Yarm\Contracts\SearchIndex::class, $index);
        $rows = null;
        $view = \Mockery::mock(\Illuminate\Contracts\View\View::class);
        $view->shouldReceive('render')->once()->andReturn('');
        View::shouldReceive('make')->once()->withArgs(function ($name, $data) use (&$rows) {
            $rows = $data['rows'];
            return $name === 'yarm::ydbviews.citation.citationView';
        })->andReturn($view);
        $service = new class extends SearchWorkflowService {
            public function buildSearchInfo($request, $criteria) { return []; }
        };
        $service->search($request);
        $this->assertNotNull($rows);
        $this->assertSame([1], $rows->pluck('id')->all());
        $this->assertSame(1, $rows->total());
        $this->assertSame(1, session('listViewDataCounter'));
    }

    public function test_ajax_search_rechecks_cached_full_text_hits_against_current_group(): void
    {
        $this->login('Website');
        $request = $this->request();
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $request->session()->put('searchKeys', ['search_in' => 'text', 'field0' => ['title'],
            'criterium0' => ['LIKE'], 'search0' => ['Record'], 'library' => 'both', 'sort1' => 'title']);
        $request->session()->put('esArrayIds', [1, 2, 3, 4, 5]);
        $request->session()->put('restrict2usergroups', '10');
        $rows = null;
        $view = \Mockery::mock(\Illuminate\Contracts\View\View::class);
        $view->shouldReceive('render')->once()->andReturn('');
        View::shouldReceive('make')->once()->withArgs(function ($name, $data) use (&$rows) {
            $rows = $data['rows'];
            return $name === 'yarm::ydbviews.citation.citationView_Data';
        })->andReturn($view);
        (new \Yarm\Yarm\Http\Controllers\RefListViewController)->citationFetchSearch_data($request);
        $this->assertNotNull($rows);
        $this->assertSame([1], $rows->pluck('id')->all());
        $this->assertSame(1, session('listViewDataCounter'));
    }

    public function test_optional_own_filter_still_narrows_an_authors_direct_search_export(): void
    {
        $this->login('Author/Editor (own records)');
        $request = $this->request(['view_export' => 'Export', 'search_in' => 'refs', 'show_own' => '1',
            'field0' => ['id'], 'criterium0' => ['>'], 'search0' => ['0']]);
        $this->assertCount(0, (new ExportRequestWorkflowService)->exportDataApiRequest($request, [], ''));
    }
}
