<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\DupController;
use Yarm\Yarm\Http\Controllers\RefController;
use Yarm\Yarm\Models\Format;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ReferenceDataCache;
use Yarm\Yarm\Services\RefSaveWorkflowService;

class RemainingReviewFixesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'review_fixes', 'database.connections.review_fixes' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('review_fixes');
        Auth::forgetGuards();
    }

    public function test_text_editions_are_rejected_before_browser_create_or_update(): void
    {
        // Creation now authorizes before validating input. Exercise edition
        // validation as an authorized caller without touching the database.
        $user = (new User)->forceFill(['id' => 1, 'enabled' => 'true']);
        $user->setRelation('roles', collect());
        $this->actingAs($user);
        Gate::define('create-ref', fn () => true);
        foreach (['2nd edition', '2.5', '32768'] as $edition) {
            foreach (['store', 'validForUpdate'] as $action) {
                try {
                    $controller = $this->app->make(RefController::class);
                    $controller->$action(new Request(['edition' => $edition]));
                    $this->fail('Invalid edition must be rejected before database access.');
                } catch (\Illuminate\Validation\ValidationException $error) {
                    $this->assertArrayHasKey('edition', $error->errors());
                    $this->assertStringNotContainsString('SQL', json_encode($error->errors()));
                }
            }
        }
    }

    public function test_save_failures_are_reported_without_exposing_database_details(): void
    {
        $ref = new class extends Ref {
            public function save(array $options = []) { throw new \RuntimeException('SQLSTATE secret SQL bindings'); }
        };
        $response = (new RefSaveWorkflowService)->getAndSaveRef(new Request, $ref, fn ($request, $ref) => $ref);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('Unable to save the record. Please try again.', session('alert-danger'));
        $this->assertStringNotContainsString('SQLSTATE', session('alert-danger'));
    }

    public function test_numeric_and_optional_editions_remain_valid(): void
    {
        $controller = $this->app->make(RefController::class);
        foreach ([2, '2', 32767, -32768, null, ''] as $edition) {
            [$valid] = $controller->validForUpdate(new Request(['edition' => $edition]));
            $this->assertTrue($valid);
        }
    }

    public function test_both_quick_duplicate_queries_match_null_and_empty_containers_but_keep_other_criteria(): void
    {
        Schema::create('refs', function ($table) {
            $table->id(); $table->integer('type_id'); $table->integer('language_target_id');
            $table->string('title'); $table->string('year'); $table->string('container')->nullable();
            $table->integer('edition')->nullable(); $table->string('no_dups')->nullable();
        });
        foreach ([1 => null, 2 => '', 3 => 'Journal A', 4 => 'Journal A', 5 => 'Journal B', 6 => null] as $id => $container) {
            DB::table('refs')->insert(['id' => $id, 'type_id' => 1, 'language_target_id' => 2,
                'title' => $id === 6 ? 'Different title' : 'Same title', 'year' => '2026',
                'container' => $container, 'edition' => 1]);
        }
        $query = DupController::CheckHasDupsQuickWithAddSelect(Ref::query()->select('refs.*'));
        $this->assertSame('2', (string) $query->where('refs.id', 1)->first()->dupIds);
        $this->assertSame([1, 2, 3, 4], DupController::scopeToQuickDuplicates(Ref::query())->orderBy('id')->pluck('id')->all());
        DB::table('refs')->where('id', 1)->update(['no_dups' => '2']);
        $this->assertNotContains(1, DupController::scopeToQuickDuplicates(Ref::query())->pluck('id')->all());
        DB::table('refs')->where('id', 2)->update(['edition' => 2]);
        $this->assertNotContains(2, DupController::scopeToQuickDuplicates(Ref::query())->pluck('id')->all());
    }

    public function test_disabled_login_message_requires_the_correct_password_and_never_authenticates(): void
    {
        Schema::create('users', function ($table) {
            $table->id(); $table->string('name'); $table->string('email'); $table->string('password');
            $table->string('enabled'); $table->timestamp('email_verified_at')->nullable(); $table->rememberToken(); $table->timestamps();
        });
        DB::table('users')->insert(['id' => 1, 'name' => 'Disabled', 'email' => 'Disabled@example.test',
            'password' => Hash::make('correct-password'), 'enabled' => 'false']);
        $wrong = $this->postJson('/login', ['email' => 'disabled@example.test', 'password' => 'wrong-password']);
        $wrong->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertStringNotContainsString('disabled', json_encode($wrong->json('errors')));
        $this->assertGuest();
        $this->postJson('/login', ['email' => 'DISABLED@example.test', 'password' => 'correct-password'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Your account is disabled. Please contact an administrator.');
        $this->assertGuest();
    }

    public function test_endnote_xml_is_hidden_and_an_old_preference_falls_back_without_changing_format_data(): void
    {
        Schema::create('formats', function ($table) { $table->id(); $table->string('name'); $table->string('enabled'); });
        DB::table('formats')->insert([
            ['id' => 1, 'name' => 'PDF', 'enabled' => 'true'],
            ['id' => 2, 'name' => 'Endnote XML', 'enabled' => 'true'],
            ['id' => 3, 'name' => 'ENDNOTE', 'enabled' => 'true'],
        ]);
        ReferenceDataCache::clearFormats();
        $user = new User;
        $user->setRelation('options', (object) ['export_style' => 2]);
        Auth::setUser($user);
        $this->assertArrayNotHasKey('endnote xml', Format::listFormats4Selectbox());
        $this->assertArrayHasKey('endnote', Format::listFormats4Selectbox());
        $this->assertSame('pdf', Format::setFormatPreference());
        $this->assertSame('true', DB::table('formats')->where('id', 2)->value('enabled'));
    }
}
