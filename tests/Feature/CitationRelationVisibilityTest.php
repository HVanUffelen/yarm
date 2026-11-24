<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Services\ReferenceDataResolver;

class CitationRelationVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'citation_visibility', 'database.connections.citation_visibility' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        Schema::create('refs', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->integer('user_id'); $t->integer('status_id');
            $t->string('primarytxt'); $t->integer('type_id'); $t->integer('language_target_id');
            $t->string('container')->nullable(); $t->timestamps();
        });
        Schema::create('groups', fn (Blueprint $t) => $t->id());
        Schema::create('group_ref', function (Blueprint $t) { $t->integer('ref_id'); $t->integer('group_id'); });
        Schema::create('child_parent', function (Blueprint $t) {
            $t->id(); $t->integer('parent_id'); $t->integer('child_pub_id')->default(0);
            $t->integer('child_tr_id')->default(0); $t->integer('child_adapt_id')->default(0); $t->timestamps();
        });
        Schema::create('names', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('first_name'); });
        Schema::create('name_ref', function (Blueprint $t) {
            $t->integer('ref_id'); $t->integer('name_id'); $t->integer('role_id'); $t->integer('position')->default(1); $t->timestamps();
        });
        Schema::create('keywords', function (Blueprint $t) { $t->id(); $t->integer('name_id'); });
        Schema::create('keyword_ref', function (Blueprint $t) { $t->integer('ref_id'); $t->integer('keyword_id'); });
        DB::table('groups')->insert([['id' => 10], ['id' => 20]]);
        foreach (range(1, 12) as $id) {
            DB::table('refs')->insert(['id' => $id, 'title' => 'Record '.$id, 'user_id' => 2,
                'status_id' => $id % 2 === 1 || $id === 8 ? 1 : ($id === 2 ? 3 : 2),
                'primarytxt' => in_array($id, [2, 3, 10, 12]) ? 'false' : 'true',
                'type_id' => $id === 9 ? 1 : 2, 'language_target_id' => 1,
                'container' => $id === 10 ? 'Record 9' : null]);
            DB::table('group_ref')->insert(['ref_id' => $id, 'group_id' => $id === 8 ? 20 : 10]);
        }
        DB::table('child_parent')->insert([
            ['parent_id' => 1, 'child_pub_id' => 2, 'child_tr_id' => 0, 'child_adapt_id' => 0],
            ['parent_id' => 4, 'child_pub_id' => 3, 'child_tr_id' => 0, 'child_adapt_id' => 0],
            ['parent_id' => 5, 'child_pub_id' => 0, 'child_tr_id' => 6, 'child_adapt_id' => 0],
            ['parent_id' => 7, 'child_pub_id' => 0, 'child_tr_id' => 0, 'child_adapt_id' => 8],
        ]);
        DB::table('names')->insert(['id' => 1, 'name' => 'Writer', 'first_name' => 'Example']);
        DB::table('name_ref')->insert(['ref_id' => 11, 'name_id' => 1, 'role_id' => 1]);
        DB::table('keywords')->insert(['id' => 1, 'name_id' => 1]);
        DB::table('keyword_ref')->insert(['ref_id' => 12, 'keyword_id' => 1]);
        $resolver = \Mockery::mock(ReferenceDataResolver::class);
        $resolver->shouldReceive('statusId')->with('Checked')->andReturn(1);
        $resolver->shouldReceive('statusId')->with('Denied')->andReturn(3);
        $resolver->shouldReceive('typeId')->with('Book Whole')->andReturn(1);
        $resolver->shouldReceive('roleId')->with('author')->andReturn(1);
        $this->app->instance(ReferenceDataResolver::class, $resolver);
        $this->app->instance(\Yarm\Yarm\Services\ExtensionRegistry::class, new \Yarm\Yarm\Services\ExtensionRegistry);
        $request = Request::create('/yarm/search');
        $request->setLaravelSession(app('session')->driver());
        $request->setUserResolver(fn () => auth()->user());
        $this->app->instance('request', $request);
        $this->login('Website');
        request()->session()->put('restrict2usergroups', '10');
    }

    private function login(string $role): void
    {
        $user = (new User)->forceFill(['id' => 1, 'enabled' => 'true']);
        $user->setRelation('roles', collect([(new Roles4user)->forceFill(['role' => $role])]));
        $this->actingAs($user);
    }

    private function sources()
    {
        return Ref::whereIn('id', [1, 3, 5, 7, 9, 11])->with('names')->get()->keyBy('id');
    }

    private function flags($refs): array
    {
        return [$refs[1]->checkChildPubs(), $refs[3]->checkParentPubs(), $refs[5]->checkTranslations(),
            $refs[7]->checkAdaptations(), $refs[9]->checkAntho_Chapters(), $refs[11]->checkChildPubs()];
    }

    public function test_fallback_flags_do_not_reveal_hidden_relationships(): void
    {
        $this->assertSame(array_fill(0, 6, false), $this->flags($this->sources()));
    }

    public function test_batch_flags_do_not_reveal_hidden_relationships(): void
    {
        $refs = $this->sources();
        Ref::preloadCitationListFlags($refs);
        $this->assertSame(array_fill(0, 6, false), $this->flags($refs));
    }

    public function test_cached_admin_flags_are_not_reused_after_switching_to_website_visibility(): void
    {
        $this->login('Admin');
        request()->session()->forget('restrict2usergroups');
        $refs = $this->sources();
        Ref::preloadCitationListFlags($refs);
        $this->assertSame(array_fill(0, 6, true), $this->flags($refs));
        $this->login('Website');
        request()->session()->put('restrict2usergroups', '10');
        $this->assertSame(array_fill(0, 6, false), $this->flags($refs));
    }

    public function test_author_flags_keep_cross_owner_read_access_but_exclude_denied(): void
    {
        $this->login('Author/Editor (own records)');
        request()->session()->forget('restrict2usergroups');
        $refs = $this->sources();
        Ref::preloadCitationListFlags($refs);
        $this->assertSame([false, true, true, true, true, true], $this->flags($refs));
    }

    public function test_legacy_unscoped_prefetched_attributes_do_not_authorize_an_indicator(): void
    {
        $ref = Ref::find(5);
        $ref->setAttribute('_prefetched_translations', true);
        $this->assertFalse($ref->checkTranslations());
    }

    public function test_visible_relationship_buttons_still_render_and_hidden_buttons_are_absent(): void
    {
        $ref = Ref::find(5);
        $ref->setRelation('files', collect());
        $ref->setRelation('identifiers', collect());
        $html = view('yarm::ydbviews.citation.inc.files_ident_prim_sec_inc', ['ref' => $ref])->render();
        $this->assertStringNotContainsString('for-translations', $html);
        DB::table('refs')->where('id', 6)->update(['status_id' => 1]);
        $html = view('yarm::ydbviews.citation.inc.files_ident_prim_sec_inc', ['ref' => $ref])->render();
        $this->assertStringContainsString('for-translations', $html);
    }

    public function test_same_user_group_change_invalidates_preloaded_flags(): void
    {
        request()->session()->forget('restrict2usergroups');
        $refs = $this->sources();
        Ref::preloadCitationListFlags($refs);
        $this->assertTrue($refs[7]->checkAdaptations());
        request()->session()->put('restrict2usergroups', '10');
        $this->assertFalse($refs[7]->checkAdaptations());
    }

    public function test_orphan_relationships_do_not_enable_buttons_in_either_path(): void
    {
        DB::table('child_parent')->where('parent_id', 5)->update(['child_tr_id' => 999]);
        $refs = $this->sources();
        $this->assertFalse($refs[5]->checkTranslations());
        Ref::preloadCitationListFlags($refs);
        $this->assertFalse($refs[5]->checkTranslations());
    }

    public function test_malformed_group_restriction_keeps_all_preloaded_indicators_false(): void
    {
        $this->login('Admin');
        request()->session()->put('restrict2usergroups', 'bad-group');
        $refs = $this->sources();
        Ref::preloadCitationListFlags($refs);
        $this->assertSame(array_fill(0, 6, false), $this->flags($refs));
    }

    public function test_current_batch_flags_need_no_additional_record_queries_and_keep_extension_hook(): void
    {
        $seen = [];
        app(\Yarm\Yarm\Services\ExtensionRegistry::class)->handle('reference.preload-citation-list-flags',
            function ($refs) use (&$seen) { $seen = $refs->pluck('id')->all(); return true; });
        $refs = $this->sources();
        Ref::preloadCitationListFlags($refs);
        $this->assertSame([1, 3, 5, 7, 9, 11], $seen);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->assertSame(array_fill(0, 6, false), $this->flags($refs));
        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function test_hidden_detail_is_stopped_before_extension_profile_resolution(): void
    {
        auth()->user()->email_verified_at = now();
        $registry = \Mockery::mock(\Yarm\Yarm\Services\ReferenceDetailViewRegistry::class);
        $registry->shouldNotReceive('resolve');
        $this->app->instance(\Yarm\Yarm\Services\ReferenceDetailViewRegistry::class, $registry);
        $view = \Mockery::mock(\Illuminate\Contracts\View\View::class);
        \Illuminate\Support\Facades\View::shouldReceive('make')->once()
            ->with('yarm::ydbviews.add_edit.deleted', [], [])->andReturn($view);
        $this->assertSame($view, app(\Yarm\Yarm\Http\Controllers\RefController::class)->show(request(), 8));
    }
}
