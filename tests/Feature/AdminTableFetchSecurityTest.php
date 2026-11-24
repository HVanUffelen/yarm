<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Yarm\Yarm\Services\ExtensionRegistry;

class AdminTableFetchSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'admin_fetch_security', 'database.connections.admin_fetch_security' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        $this->withoutMiddleware([
            \Yarm\Yarm\Middleware\LoadUserRelations::class,
            \Yarm\Yarm\Middleware\SetUserLanguage::class,
        ]);
        // Isolate this contract from installed extensions and their reference data.
        $this->app->instance(ExtensionRegistry::class, new ExtensionRegistry);
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email'); $t->string('password');
            $t->string('remember_token')->nullable(); $t->string('enabled');
        });
        foreach (['languages', 'groups', 'formats', 'styles'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id(); $t->string('name'); $t->string('enabled')->default('true');
            });
        }
        Schema::create('roles4users', function (Blueprint $t) { $t->id(); $t->string('role'); });
        Schema::create('names', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('first_name')->nullable();
            $t->string('VIAF_id')->nullable(); $t->string('WIKIDATA_id')->nullable(); $t->string('checked');
        });
        DB::table('users')->insert(['id' => 2, 'name' => 'Other Person', 'email' => 'private@example.test',
            'password' => 'HASH_SENTINEL', 'remember_token' => 'TOKEN_SENTINEL', 'enabled' => 'true']);
        DB::table('names')->insert(['id' => 1, 'name' => 'Review Author', 'checked' => 'false']);
        Gate::define('admin', fn () => false);
        Gate::define('modify-own-options', fn () => true);
        $user = (new User)->forceFill(['id' => 1, 'name' => 'Reader', 'enabled' => 'true']);
        $user->setRelation('options', null);
        $user->setRelation('roles', collect());
        $this->actingAs($user);
    }

    public static function generalTables(): array
    {
        return [['user'], ['USER'], ['option'], ['roles4user'], ['name'], ['notarealmodel']];
    }

    #[DataProvider('generalTables')]
    public function test_non_admin_cannot_fetch_general_tables_or_select_a_model(string $type): void
    {
        DB::enableQueryLog(); DB::flushQueryLog();
        $response = $this->getJson($this->endpoint($type), ['X-Requested-With' => 'XMLHttpRequest']);
        $response->assertForbidden()->assertDontSee('private@example.test');
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_anonymous_fetch_is_unauthorized(): void
    {
        auth()->logout();
        $this->getJson($this->endpoint('user'), ['X-Requested-With' => 'XMLHttpRequest'])->assertUnauthorized();
    }

    public function test_admin_can_filter_and_render_user_table_without_secrets(): void
    {
        Gate::define('admin', fn () => true);
        $this->get($this->endpoint('user', 'Other'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('private@example.test')
            ->assertDontSee('HASH_SENTINEL')->assertDontSee('TOKEN_SENTINEL');
        $this->get($this->endpoint('user', 'No match'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertDontSee('private@example.test');
    }

    public static function nameReviewTypes(): array
    {
        return [['allrefnames'], ['alluncheckedrefnames']];
    }

    #[DataProvider('nameReviewTypes')]
    public function test_dedicated_name_review_remains_available(string $type): void
    {
        $this->get($this->endpoint($type), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Review Author')->assertDontSee('private@example.test');
    }

    public function test_extension_fetch_path_still_dispatches_to_extension(): void
    {
        app(ExtensionRegistry::class)->handle('admin-table.fetch', function ($type, $query) {
            return $type === 'extensionreview' ? response('EXTENSION_REVIEW:'.$query) : null;
        });
        $this->get($this->endpoint('extensionreview', 'needle'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('EXTENSION_REVIEW:needle');
    }

    public function test_malformed_selector_and_query_are_validation_errors(): void
    {
        Gate::define('admin', fn () => true);
        foreach ([['type' => ['user']], ['type' => '../user'], ['type' => 'user', 'query' => ['Other']]] as $query) {
            $this->getJson($this->baseUrl().'?'.http_build_query($query), ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertUnprocessable();
        }
    }

    private function baseUrl(): string
    {
        return '/'.strtolower(config('yarm.sys_name')).'/adminFetch_data';
    }

    private function endpoint(string $type, string $query = ''): string
    {
        return $this->baseUrl().'?'.http_build_query(compact('type', 'query'));
    }
}
