<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\RefListViewController;
use Yarm\Yarm\Http\Controllers\RefController;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Services\ReferenceDataResolver;

class ReferenceReadVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'reference_visibility', 'database.connections.reference_visibility' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ], 'yarm.login_obligatory' => false]);
        Schema::create('refs', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->integer('user_id'); $t->integer('status_id')->nullable();
            $t->string('primarytxt')->default('true'); $t->integer('language_target_id')->default(1);
            $t->string('container')->nullable(); $t->integer('type_id')->default(1); $t->timestamps();
        });
        Schema::create('groups', fn (Blueprint $t) => $t->id());
        Schema::create('group_ref', function (Blueprint $t) { $t->integer('ref_id'); $t->integer('group_id'); });
        Schema::create('child_parent', function (Blueprint $t) {
            $t->id(); $t->integer('parent_id'); $t->integer('child_pub_id')->default(0);
            $t->integer('child_tr_id')->default(0); $t->integer('child_adapt_id')->default(0); $t->timestamps();
        });
        Schema::create('names', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('first_name'); });
        Schema::create('name_ref', function (Blueprint $t) {
            $t->integer('ref_id'); $t->integer('name_id'); $t->integer('role_id'); $t->integer('position')->default(1);
            $t->timestamps();
        });
        DB::table('groups')->insert([['id' => 10], ['id' => 20]]);
        foreach ([1 => 1, 2 => 2, 3 => 3, 4 => null, 5 => 1] as $id => $status) {
            DB::table('refs')->insert(['id' => $id, 'title' => 'Record '.$id, 'user_id' => 2, 'status_id' => $status]);
            DB::table('group_ref')->insert(['ref_id' => $id, 'group_id' => $id === 5 ? 20 : 10]);
        }
        $resolver = \Mockery::mock(ReferenceDataResolver::class);
        $resolver->shouldReceive('statusId')->with('Checked')->andReturn(1);
        $resolver->shouldReceive('statusId')->with('Denied')->andReturn(3);
        $resolver->shouldReceive('roleId')->with('author')->andReturn(1);
        $resolver->shouldReceive('typeId')->with('Book Chapter')->andReturn(2);
        $this->app->instance(ReferenceDataResolver::class, $resolver);
        $request = Request::create('/yarm/citationView/translations/1');
        $request->setLaravelSession(app('session')->driver());
        $request->setUserResolver(fn () => auth()->user());
        $this->app->instance('request', $request);
    }

    private function login(string $role): void
    {
        $user = (new User)->forceFill(['id' => 1, 'enabled' => 'true', 'email_verified_at' => now()]);
        $user->setRelation('roles', collect([(new Roles4user)->forceFill(['role' => $role])]));
        $this->actingAs($user);
    }

    private function expectRows(array $expected): void
    {
        $view = \Mockery::mock(\Illuminate\Contracts\View\View::class);
        $view->shouldReceive('render')->andReturn('visible rows');
        View::shouldReceive('make')->once()->withArgs(function ($name, $data) use ($expected) {
            $this->assertSame($expected, collect($data['rows'])->pluck('id')->all());
            return $name === 'yarm::ydbviews.citation.citationView_Data';
        })->andReturn($view);
    }

    public function test_translation_and_adaptation_lists_exclude_hidden_related_records(): void
    {
        $this->login('Website');
        request()->session()->put('restrict2usergroups', '10');
        foreach ([1, 2, 3, 4, 5] as $id) {
            DB::table('child_parent')->insert(['parent_id' => 1, 'child_tr_id' => $id, 'child_adapt_id' => $id]);
        }
        // Self-link supplies one visible source and target for each direction.
        $view = \Mockery::mock(\Illuminate\Contracts\View\View::class);
        $view->shouldReceive('render')->andReturn('visible');
        View::shouldReceive('make')->times(4)->withArgs(function ($name, $data) {
            $this->assertSame([1], collect($data['rows'])->pluck('id')->all());
            return true;
        })->andReturn($view);
        $controller = new RefListViewController;
        $controller->listTranslations(1);
        $controller->listAdaptations(1);
    }

    public function test_hidden_source_is_rejected_before_building_related_lists_or_identifier_links(): void
    {
        $this->login('Website');
        request()->session()->put('restrict2usergroups', '10');
        $controller = new RefListViewController;
        foreach (['citationViewDetail', 'listPrimary', 'listTranslations', 'listAdaptations', 'listAnthologies'] as $method) {
            foreach ([2, 5, 999] as $id) {
                try {
                    $controller->$method($id);
                    $this->fail('Unreadable source accepted: '.$method);
                } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $error) {
                    $this->assertSame(\Yarm\Yarm\Models\Ref::class, $error->getModel());
                }
            }
        }
        foreach ([2, 5, 999] as $id) {
            try {
                $controller->listSecondaryLiterature(request(), $id);
                $this->fail('Unreadable secondary-list source accepted.');
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $error) {
                $this->assertSame(\Yarm\Yarm\Models\Ref::class, $error->getModel());
            }
        }
    }

    public function test_primary_list_allows_other_owners_searchable_records_for_authors(): void
    {
        $this->login('Author/Editor (own records)');
        foreach ([1, 2, 3, 4, 5] as $id) DB::table('child_parent')->insert(['parent_id' => $id, 'child_pub_id' => 1]);
        $this->expectRows([1, 2, 4, 5]);
        (new RefListViewController)->listPrimary(1);
    }

    public function test_anthology_list_filters_chapters_by_visibility(): void
    {
        $this->login('Website');
        request()->session()->put('restrict2usergroups', '10');
        DB::table('names')->insert(['id' => 1, 'name' => 'Writer', 'first_name' => 'Example']);
        foreach ([1, 2, 3, 4, 5] as $id) {
            DB::table('refs')->where('id', $id)->update(['container' => 'Record 1', 'type_id' => 2]);
            DB::table('name_ref')->insert(['ref_id' => $id, 'name_id' => 1, 'role_id' => 1]);
        }
        $this->expectRows([1]);
        (new RefListViewController)->listAnthologies(1);
    }

    public function test_hidden_main_detail_returns_the_existing_unavailable_view_before_preparing_data(): void
    {
        $this->login('Website');
        request()->session()->put('restrict2usergroups', '10');
        $view = \Mockery::mock(\Illuminate\Contracts\View\View::class);
        View::shouldReceive('make')->once()->with('yarm::ydbviews.add_edit.deleted', [], [])->andReturn($view);
        $this->assertSame($view, app(RefController::class)->show(request(), 5));
    }

    public function test_secondary_lists_scope_keyword_matches_before_the_preview_limit(): void
    {
        $this->login('Website');
        request()->session()->put('restrict2usergroups', '10');
        Schema::create('keywords', function (Blueprint $t) { $t->id(); $t->integer('name_id'); $t->string('name'); });
        Schema::create('keyword_ref', function (Blueprint $t) { $t->integer('ref_id'); $t->integer('keyword_id'); });
        DB::table('names')->insert(['id' => 1, 'name' => 'Writer', 'first_name' => 'Example']);
        DB::table('name_ref')->insert(['ref_id' => 1, 'name_id' => 1, 'role_id' => 1]);
        DB::table('keywords')->insert(['id' => 1, 'name_id' => 1, 'name' => 'Writer']);
        foreach (range(6, 18) as $id) {
            DB::table('refs')->insert(['id' => $id, 'title' => 'Secondary '.$id, 'user_id' => 2,
                'status_id' => $id === 6 ? 1 : 2, 'primarytxt' => 'false',
                'created_at' => $id === 6 ? '2020-01-01' : '2026-01-01']);
            DB::table('group_ref')->insert(['ref_id' => $id, 'group_id' => 10]);
            DB::table('keyword_ref')->insert(['ref_id' => $id, 'keyword_id' => 1]);
            DB::table('child_parent')->insert(['parent_id' => 1, 'child_pub_id' => $id]);
        }
        $preview = \Yarm\Yarm\Models\Child_parent::getChildrenViaKeywordForRef(1, 10, request());
        $this->assertSame([6], $preview->pluck('id')->all());
        $view = \Mockery::mock(\Illuminate\Contracts\View\View::class);
        $view->shouldReceive('render')->andReturn('visible');
        View::shouldReceive('make')->times(4)->withArgs(function ($name, $data) {
            $this->assertSame([6], collect($data['rows'])->pluck('id')->all());
            return true;
        })->andReturn($view);
        $controller = new RefListViewController;
        $controller->listSecondaryLiterature(request(), 1);
        request()->merge(['show_all_keywords' => true]);
        $controller->listSecondaryLiterature(request(), 1);
    }

    public function test_http_related_routes_return_not_found_for_hidden_sources(): void
    {
        $this->withoutMiddleware([\Yarm\Yarm\Middleware\LoadUserRelations::class,
            \Yarm\Yarm\Middleware\SetUserLanguage::class]);
        $this->login('Website');
        $prefix = '/'.strtolower(config('yarm.sys_name')).'/citationView/';
        foreach (['detail', 'secondary_literature', 'primary', 'translations', 'adaptations', 'anthologies'] as $path) {
            $this->withSession(['restrict2usergroups' => '10'])->getJson($prefix.$path.'/5/')
                ->assertNotFound()->assertDontSee('Record 5');
        }
    }

    public function test_filtered_related_rows_support_the_citation_views_relationship_loading(): void
    {
        $this->login('Website');
        request()->session()->put('restrict2usergroups', '10');
        $rows = app(\Yarm\Yarm\Services\SearchRecordAccess::class)
            ->filterRecords(\Yarm\Yarm\Models\Ref::whereIn('id', [1, 2, 5])->get()->all(), request());
        $rows->loadMissing('names');
        $this->assertSame([1], $rows->pluck('id')->all());
        $this->assertTrue($rows->first()->relationLoaded('names'));
    }
}
