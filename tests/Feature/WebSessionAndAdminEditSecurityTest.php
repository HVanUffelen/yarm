<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WebSessionAndAdminEditSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'web_security', 'database.connections.web_security' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        $this->withoutMiddleware([
            \Yarm\Yarm\Middleware\LoadUserRelations::class,
            \Yarm\Yarm\Middleware\SetUserLanguage::class,
        ]);
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email'); $t->string('password');
            $t->string('enabled'); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('refs', function (Blueprint $t) { $t->id(); $t->string('title'); });
        Schema::create('options', function (Blueprint $t) {
            $t->id(); $t->integer('user_id'); $t->integer('language')->default(1);
            $t->integer('records_per_page')->default(5); $t->boolean('show_auto_completion')->default(true);
            $t->integer('show_dups')->default(0); $t->integer('max_elastic')->default(10);
            $t->string('sortorder')->nullable(); $t->integer('view_style')->default(1); $t->integer('export_style')->default(1);
        });
        Schema::create('group_user', function (Blueprint $t) {
            $t->id(); $t->integer('user_id'); $t->integer('group_id'); $t->string('preselected');
        });
        $user = new User;
        $user->forceFill(['id' => 2, 'name' => 'Reader', 'email' => 'reader@example.test',
            'password' => 'synthetic', 'enabled' => 'true'])->save();
        $user->setRelation('roles', collect());
        $user->setRelation('options', null);
        $this->actingAs($user);
        Gate::define('admin', fn () => false);
        Gate::define('modify-own-options', fn () => true);
        DB::table('refs')->insert(['id' => 2, 'title' => 'PRIVATE_REF_SENTINEL']);
        DB::table('options')->insert([['id' => 99, 'user_id' => 2], ['id' => 100, 'user_id' => 3]]);
        Route::middleware('web')->get('/_security/session-probe', fn () => response('PRIVATE_SESSION_SENTINEL'));
    }

    public function test_disabling_an_account_blocks_its_existing_browser_session(): void
    {
        $sessionKey = Auth::guard('web')->getName();
        Auth::forgetGuards();
        $this->withSession([$sessionKey => 2])->getJson('/_security/session-probe')
            ->assertOk()->assertSee('PRIVATE_SESSION_SENTINEL');
        DB::table('users')->where('id', 2)->update(['enabled' => 'false']);
        Auth::forgetGuards();
        $this->getJson('/_security/session-probe')->assertForbidden()
            ->assertDontSee('PRIVATE_SESSION_SENTINEL')->assertJsonPath('message', 'User account is disabled');
        $this->assertGuest('web');
        $this->assertNull(session($sessionKey));
    }

    public function test_disabled_browser_session_redirects_to_login_without_private_response(): void
    {
        $user = Auth::user(); $user->enabled = 'false'; $user->save();
        $this->get('/_security/session-probe')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_non_admin_cannot_change_the_model_to_read_a_private_record(): void
    {
        $this->getJson($this->endpoint('ref&2'))->assertForbidden()->assertDontSee('PRIVATE_REF_SENTINEL');
        $this->getJson($this->endpoint('user&2'))->assertForbidden();
    }

    public function test_non_admin_options_are_always_scoped_to_the_current_user(): void
    {
        $this->getJson($this->endpoint('Option&3'))->assertOk()->assertJsonPath('user_id', 2)->assertJsonPath('id', 99);
    }

    public function test_admin_can_read_the_selected_general_model(): void
    {
        Gate::define('admin', fn () => true);
        $this->getJson($this->endpoint('ref&2'))->assertOk()->assertJsonPath('title', 'PRIVATE_REF_SENTINEL');
    }

    public function test_malformed_selector_and_missing_options_are_explicit_errors(): void
    {
        $this->getJson($this->endpoint('ref'))->assertUnprocessable();
        $this->getJson($this->endpoint('option&not-an-id'))->assertUnprocessable();
        DB::table('options')->where('user_id', 2)->delete();
        $this->getJson($this->endpoint('option&2'))->assertNotFound();
    }

    private function endpoint(string $selector): string
    {
        return '/'.strtolower(config('yarm.sys_name')).'/adminTables/'.rawurlencode($selector).'/edit';
    }
}
