<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Yarm\Yarm\Services\ApiRefResponseService;
use Yarm\Yarm\Services\ApiRefModsService;
use Yarm\Yarm\Services\ReferenceDataResolver;

class ApiSecurityBoundaryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Optional host extensions eagerly load unrelated bookshelf data.
        $this->withoutMiddleware(\Yarm\Yarm\Middleware\LoadUserRelations::class);
        // Entirely separate, disposable database: no host/test database changes.
        config(['database.default' => 'api_security', 'database.connections.api_security' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ], 'yarm.login_obligatory' => true]);
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email'); $t->string('password');
            $t->string('enabled'); $t->timestamp('email_verified_at')->nullable(); $t->timestamps();
        });
        Schema::create('roles4users', function (Blueprint $t) {
            $t->id(); $t->string('role'); $t->string('slug'); $t->text('permissions'); $t->timestamps();
        });
        Schema::create('roles4user_user', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('user_id'); $t->unsignedInteger('roles4user_id'); $t->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id(); $t->morphs('tokenable'); $t->text('name'); $t->string('token', 64)->unique();
            $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable(); $t->timestamps();
        });
        Schema::create('refs', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('user_id'); $t->string('title'); $t->string('subtitle')->nullable(); $t->string('year');
            $t->unsignedInteger('status_id')->nullable(); $t->unsignedInteger('type_id'); $t->string('primarytxt'); $t->text('notes')->nullable(); $t->timestamps();
        });
        Schema::create('statuses', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('licenses', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('enabled'); });
        Schema::create('languages', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('code'); });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('enabled'); });
        Schema::create('options', function (Blueprint $t) { $t->id(); $t->unsignedInteger('user_id'); });
        Schema::create('groups', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('enabled'); });
        Schema::create('files', function (Blueprint $t) { $t->id(); $t->unsignedInteger('ref_id'); });
        Schema::create('group_ref', function (Blueprint $t) { $t->id(); $t->unsignedInteger('ref_id'); $t->unsignedInteger('group_id'); });
        Schema::create('group_user', function (Blueprint $t) { $t->id(); $t->unsignedInteger('user_id'); $t->unsignedInteger('group_id'); $t->string('preselected')->nullable(); $t->timestamps(); });
        DB::table('statuses')->insert([['id' => 91, 'name' => 'Checked'], ['id' => 92, 'name' => 'Denied']]);
        DB::table('refs')->insert([
            ['id' => 101, 'user_id' => 2, 'title' => 'Own title', 'year' => '2026', 'status_id' => 91, 'type_id' => 37, 'primarytxt' => 'false'],
            ['id' => 102, 'user_id' => 1, 'title' => 'Other title', 'year' => '2026', 'status_id' => 91, 'type_id' => 37, 'primarytxt' => 'false'],
            ['id' => 103, 'user_id' => 1, 'title' => 'Private title', 'year' => '2025', 'status_id' => 92, 'type_id' => 37, 'primarytxt' => 'false'],
        ]);
        DB::table('files')->insert([['id' => 51, 'ref_id' => 101], ['id' => 52, 'ref_id' => 102], ['id' => 53, 'ref_id' => 103]]);
        DB::table('group_ref')->insert([['ref_id' => 101, 'group_id' => 701], ['ref_id' => 102, 'group_id' => 702]]);
        ReferenceDataResolver::clear();
        $this->app->bind(ApiRefResponseService::class, fn () => new class extends ApiRefResponseService {
            public function addInfoForResponse($ref) { return ['id' => $ref->id, 'title' => $ref->title, 'notes' => $ref->notes]; }
        });
        $mods = \Mockery::mock(ApiRefModsService::class);
        $mods->shouldReceive('convertToMods')->andReturn('<mods/>');
        $this->app->instance(ApiRefModsService::class, $mods);
    }

    public function test_record_detail_filters_importer_notes_without_changing_stored_notes(): void
    {
        $this->login();
        $service = \Yarm\Yarm\Services\ImportNoteService::class;
        foreach ([
            ['Public note.'."\n\n".$service::START_MARKER."\nInternal correction\n".$service::END_MARKER."\n\nAuto-check failed: internal failure", 'Public note.'],
            [$service::START_MARKER."\nOnly internal\n".$service::END_MARKER, ''],
            ["  Ordinary note\n", "  Ordinary note\n"],
            [null, null],
        ] as [$stored, $expected]) {
            DB::table('refs')->where('id', 101)->update(['notes' => $stored]);
            $this->getJson('/api/refs/101')->assertOk()->assertJsonPath('data.notes', $expected);
            $this->assertSame($stored, DB::table('refs')->where('id', 101)->value('notes'));
        }
    }

    private function useRealReferenceResponses(): void
    {
        Schema::create('identifier_types', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('names', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('name_ref', function (Blueprint $t) {
            $t->unsignedInteger('ref_id'); $t->unsignedInteger('name_id');
            $t->unsignedInteger('role_id'); $t->integer('position'); $t->timestamps();
        });
        Schema::create('keywords', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('translation')->nullable(); $t->unsignedInteger('name_id')->nullable();
        });
        Schema::create('keyword_ref', function (Blueprint $t) { $t->unsignedInteger('ref_id'); $t->unsignedInteger('keyword_id'); });
        Schema::create('identifiers', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('ref_id'); $t->unsignedInteger('identifier_type_id');
            $t->string('value'); $t->string('comment')->nullable(); $t->unsignedInteger('license_id');
        });
        $this->app->instance(ApiRefResponseService::class, new ApiRefResponseService);
    }

    private function notesWithDiagnostics(): string
    {
        $service = \Yarm\Yarm\Services\ImportNoteService::class;
        return "## Tieck bibliographic notes\n\n**Edition:** Original text.\n\n"
            . $service::START_MARKER . "\nImporter actions during import\n- Internal correction\n" . $service::END_MARKER
            . "\n\nAuto-check failed: internal failure";
    }

    public function test_search_responses_filter_diagnostics_and_preserve_markdown_and_storage(): void
    {
        $this->login();
        $this->useRealReferenceResponses();
        $stored = $this->notesWithDiagnostics();
        DB::table('refs')->where('id', 101)->update(['notes' => $stored]);
        foreach ([false, true] as $pagination) {
            $url = '/api/search?' . http_build_query(['search' => [['field' => 'id', 'criterium' => 'equal', 'term' => '101']],
                'pagination' => $pagination ? 'true' : 'false']);
            $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.notes', "## Tieck bibliographic notes\n\n**Edition:** Original text.");
        }
        $this->assertSame($stored, DB::table('refs')->where('id', 101)->value('notes'));
    }

    public function test_write_response_callbacks_filter_diagnostics_for_create_put_and_patch(): void
    {
        $this->login();
        $this->useRealReferenceResponses();
        $stored = $this->notesWithDiagnostics();
        DB::table('refs')->where('id', 101)->update(['notes' => $stored]);
        $workflow = \Mockery::mock(\Yarm\Yarm\Services\ApiRefWriteWorkflowService::class);
        // Exercise the controller's actual response callbacks while leaving
        // write persistence to its existing workflow tests.
        $respond = function (...$arguments) {
            $ref = \Yarm\Yarm\Models\Ref::find(101);
            $response = $arguments[13]($arguments[11]($ref), 'Saved', 200);
            $this->assertSame($this->notesWithDiagnostics(), $ref->notes);
            return $response;
        };
        $workflow->shouldReceive('store')->once()->andReturnUsing($respond);
        $workflow->shouldReceive('update')->twice()->andReturnUsing($respond);
        $this->app->instance(\Yarm\Yarm\Services\ApiRefWriteWorkflowService::class, $workflow);
        foreach ([['POST', '/api/refs'], ['PUT', '/api/refs/101'], ['PATCH', '/api/refs/101']] as [$method, $url]) {
            $this->json($method, $url, ['title' => 'Example'])->assertOk()
                ->assertJsonPath('data.notes', "## Tieck bibliographic notes\n\n**Edition:** Original text.");
        }
        $this->assertSame($stored, DB::table('refs')->where('id', 101)->value('notes'));
    }

    public function test_batch_response_callbacks_filter_diagnostics_and_preserve_partial_failure_status(): void
    {
        $this->login();
        $this->useRealReferenceResponses();
        $stored = $this->notesWithDiagnostics();
        DB::table('refs')->where('id', 101)->update(['notes' => $stored]);
        $workflow = \Mockery::mock(\Yarm\Yarm\Services\ApiRefWriteWorkflowService::class)->makePartial();
        $workflow->shouldReceive('update')->twice()->andReturnUsing(function (...$arguments) {
            return $arguments[13]($arguments[11](\Yarm\Yarm\Models\Ref::find(101)), 'Saved', 200);
        });
        $this->app->instance(\Yarm\Yarm\Services\ApiRefWriteWorkflowService::class, $workflow);
        foreach (['batch-update', 'batch-patch'] as $operation) {
            $this->postJson('/api/refs/' . $operation, ['refs' => [['id' => 101, 'title' => 'Example'], ['id' => 0]]])
                ->assertStatus(207)->assertJsonPath('data.updated', 1)->assertJsonPath('data.failed', 1)
                ->assertJsonPath('data.results.0.response.data.notes', "## Tieck bibliographic notes\n\n**Edition:** Original text.")
                ->assertJsonPath('data.results.1.status', 422);
        }
        $this->assertSame($stored, DB::table('refs')->where('id', 101)->value('notes'));
    }

    public function test_shared_response_omits_internal_only_notes_and_preserves_unmarked_notes(): void
    {
        $this->useRealReferenceResponses();
        $service = \Yarm\Yarm\Services\ImportNoteService::class;
        foreach ([$service::START_MARKER . "\nOnly internal\n" . $service::END_MARKER, "  Ordinary **Markdown**\n", null] as $stored) {
            DB::table('refs')->where('id', 101)->update(['notes' => $stored]);
            $ref = \Yarm\Yarm\Models\Ref::find(101);
            $response = app(ApiRefResponseService::class)->addInfoForResponse($ref)->toArray();
            if ($stored === null || str_contains($stored, $service::START_MARKER)) {
                $this->assertArrayNotHasKey('notes', $response);
            } else {
                $this->assertSame($stored, $response['notes']);
            }
            $this->assertSame($stored, $ref->notes);
            $this->assertSame($stored, DB::table('refs')->where('id', 101)->value('notes'));
        }
    }

    private function login(string $role = 'Editor (own records)', bool $enabled = true): User
    {
        $id = $role === 'Admin' ? 1 : 2;
        DB::table('users')->insert(['id' => $id, 'name' => $role, 'email' => "$id@example.test", 'password' => 'unused', 'enabled' => $enabled ? 'true' : 'false']);
        $permissions = match ($role) {
            'Admin' => ['admin' => true],
            'Guest' => [],
            'Editor (group records)' => ['edit-only-group-ref' => true, 'update-only-group-ref' => true, 'export-ref' => true],
            default => ['edit-only-own-ref' => true, 'update-only-own-ref' => true, 'export-ref' => true],
        };
        DB::table('roles4users')->insert(['id' => 77, 'role' => $role, 'slug' => strtolower($role), 'permissions' => json_encode($permissions)]);
        DB::table('roles4user_user')->insert(['user_id' => $id, 'roles4user_id' => 77]);
        $user = User::find($id);
        $token = $user->createToken('security-test', ['*'], now()->addHours(2));
        $this->withToken($token->plainTextToken);
        return $user;
    }

    public function test_invalid_ids_return_validation_errors_in_read_write_mods_and_batch(): void
    {
        $this->login('Admin');
        foreach (['abc', '0', '-1', '1.5', '1e2'] as $id) {
            $this->getJson('/api/refs/'.$id)->assertUnprocessable()->assertJsonValidationErrors('id');
            $this->putJson('/api/refs/'.$id, ['title' => 'Changed'])->assertUnprocessable();
            $this->patchJson('/api/refs/'.$id, ['title' => 'Changed'])->assertUnprocessable();
            $this->deleteJson('/api/refs/'.$id)->assertUnprocessable();
            $this->getJson('/api/showMods/'.$id)->assertUnprocessable()->assertJsonValidationErrors('fileId');
        }
        $this->postJson('/api/refs/batch-update', ['refs' => [['id' => '1.5', 'title' => 'Changed']]])
            ->assertStatus(207)->assertJsonPath('data.results.0.status', 422);
        $this->assertSame('Own title', DB::table('refs')->where('id', 101)->value('title'));
    }

    public function test_creation_requires_each_required_field_with_field_specific_errors(): void
    {
        $this->login('Admin');
        foreach (['title', 'year', 'type_id'] as $field) {
            $payload = ['title' => 'New', 'year' => '2026', 'type_id' => 37];
            unset($payload[$field]);
            $this->postJson('/api/refs', $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertSame(3, DB::table('refs')->count());
    }

    public function test_invalid_editions_return_field_validation_errors_in_api_writes(): void
    {
        $this->login('Admin');
        foreach (['2nd edition', '2.5', 32768] as $edition) {
            $this->postJson('/api/refs', ['title' => 'New', 'year' => '2026', 'type_id' => 37, 'edition' => $edition])
                ->assertUnprocessable()->assertJsonValidationErrors('edition');
            $this->putJson('/api/refs/101', ['edition' => $edition])->assertUnprocessable()->assertJsonValidationErrors('edition');
            $this->patchJson('/api/refs/101', ['edition' => $edition])->assertUnprocessable()->assertJsonValidationErrors('edition');
        }
        $this->assertSame(3, DB::table('refs')->count());
    }

    public function test_statusless_records_are_searchable_and_exportable_but_denied_and_other_owners_stay_hidden(): void
    {
        $this->login();
        $this->bindExportRenderer();
        DB::table('refs')->where('id', 101)->update(['status_id' => null]);
        DB::table('refs')->where('id', 102)->update(['status_id' => null]);
        DB::table('refs')->where('id', 103)->update(['user_id' => 2]);
        $search = fn ($field, $term) => '/api/search?'.http_build_query(['search' => [['field' => $field, 'criterium' => 'equal', 'term' => $term]]]);
        $this->getJson($search('year', '2026'))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($search('id', '101'))->assertOk();
        $this->getJson('/api/buildCustomExport?export_as=mods&field=id&criterium=equal&search=101')->assertOk()->assertContent('101');
        $this->getJson('/api/buildCustomExport?export_as=mods&field=id&criterium=equal&search=102')->assertNotFound();
        $this->getJson($search('id', '103'))->assertOk()->assertJsonPath('message', 'Empty result. No data found');
        $this->getJson('/api/buildCustomExport?export_as=mods&field=id&criterium=equal&search=103')->assertNotFound();
    }

    private function bindExportRenderer(): void
    {
        // Exercise the real export query and authorization, without requiring
        // the unrelated full bibliographic schema and MODS transformation.
        $this->app->bind(\Yarm\Yarm\Http\Controllers\ExportController::class, fn () => new class extends \Yarm\Yarm\Http\Controllers\ExportController {
            public function buildModsCollection($resultArray, $phaidraUploader, $fileId, $format)
            {
                return $resultArray->pluck('id')->implode(',');
            }
        });
    }

    public function test_website_search_and_export_remain_checked_only(): void
    {
        $this->login('Website');
        $this->bindExportRenderer();
        DB::table('refs')->where('id', 101)->update(['status_id' => null]);
        $query = http_build_query(['search' => [['field' => 'year', 'criterium' => 'equal', 'term' => '2026']]]);
        $this->getJson('/api/search?'.$query)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', 102);
        $this->getJson('/api/buildCustomExport?export_as=mods&field=id&criterium=equal&search=101')->assertNotFound();
        $this->getJson('/api/buildCustomExport?export_as=mods&field=id&criterium=equal&search=102')->assertOk()->assertContent('102');
    }

    public function test_browser_exact_id_shortcut_includes_statusless_and_excludes_denied_records(): void
    {
        \Illuminate\Support\Facades\Auth::setUser($this->login());
        DB::table('refs')->where('id', 101)->update(['status_id' => null]);
        $service = app(\Yarm\Yarm\Services\SearchWorkflowService::class);
        $method = new \ReflectionMethod($service, 'runSimpleExactIdSearch');
        $request = new \Illuminate\Http\Request(['search0' => ['101'], 'library' => 'both']);
        $this->assertSame([101], $method->invoke($service, $request)->pluck('id')->all());
        $request->merge(['search0' => ['103']]);
        $this->assertSame([], $method->invoke($service, $request)->pluck('id')->all());
    }

    public function test_anonymous_public_search_only_returns_checked_records_in_both_query_paths(): void
    {
        config(['yarm.login_obligatory' => false]);
        DB::table('refs')->where('id', 101)->update(['status_id' => null]);
        $request = new \Illuminate\Http\Request([
            'field0' => ['title'], 'criterium0' => ['like'], 'search0' => [''], 'search_in' => 'refs',
        ]);
        $request->setLaravelSession($this->app['session.store']);
        $query = \Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController::addWhereClauses(
            $request, false, \Yarm\Yarm\Models\Ref::query(), 'refs', null, []
        );
        $this->assertSame([102], $query->pluck('id')->all());
        $service = app(\Yarm\Yarm\Services\SearchWorkflowService::class);
        $exactId = new \ReflectionMethod($service, 'runSimpleExactIdSearch');
        foreach ([101 => [], 102 => [102], 103 => []] as $id => $expected) {
            $request->merge(['search0' => [(string) $id]]);
            $this->assertSame($expected, $exactId->invoke($service, $request)->pluck('id')->all());
        }
        DB::table('statuses')->where('id', 91)->update(['name' => 'Unavailable']);
        ReferenceDataResolver::clear();
        $request->merge(['search0' => ['101']]);
        $this->assertSame([], $exactId->invoke($service, $request)->pluck('id')->all());
        $query = \Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController::addWhereClauses(
            $request, false, \Yarm\Yarm\Models\Ref::query(), 'refs', null, []
        );
        $this->assertSame([], $query->pluck('id')->all());
    }

    public function test_refinement_page_renders_with_empty_and_partial_search_sessions(): void
    {
        config(['yarm.login_obligatory' => false]);
        $form = \Mockery::mock(\Yarm\Yarm\Services\SearchFormPreparationService::class)->makePartial();
        $form->shouldAllowMockingProtectedMethods();
        $form->shouldReceive('makeArrayList')->andReturn([
            'genre' => [], 'keyword' => [], 'language' => [], 'status' => [], 'type' => [],
        ]);
        $this->app->instance(\Yarm\Yarm\Services\SearchFormPreparationService::class, $form);
        $bufferLevel = ob_get_level();
        try {
            foreach ([[], ['field0' => ['title'], 'search0' => ['Example']]] as $keys) {
                $this->withSession(['searchKeys' => $keys])->get(route('searchRefine'))
                    ->assertOk()->assertViewHas('library_value', 'both')
                    ->assertViewHas('showas_value', 'bibliography');
            }
        } finally {
            while (ob_get_level() > $bufferLevel) ob_end_clean();
        }
    }

    public function test_invalid_write_values_return_422_without_mutation(): void
    {
        $this->login('Admin');
        $this->postJson('/api/refs', ['title' => 'New', 'year' => '2026', 'type_id' => 37, 'notes' => '<b>invalid</b>'])
            ->assertUnprocessable();
        $this->putJson('/api/refs/101', ['notes' => '<b>invalid</b>'])->assertUnprocessable();
        $this->assertSame(3, DB::table('refs')->count());
        $this->assertSame('Own title', DB::table('refs')->where('id', 101)->value('title'));
    }

    public function test_api_creation_defaults_to_checked_and_preserves_explicit_and_update_statuses(): void
    {
        $service = app(\Yarm\Yarm\Services\ApiRefPreparationService::class);
        $payload = ['title' => 'New', 'year' => '2026', 'type_id' => 37];
        foreach ([[], ['status_id' => null], ['status_id' => 92]] as $status) {
            $ref = $service->fillRef(new \Illuminate\Http\Request($payload + $status), new \Yarm\Yarm\Models\Ref());
            $this->assertSame($status['status_id'] ?? 91, $ref->status_id);
        }
        $ref = \Yarm\Yarm\Models\Ref::find(103);
        $updated = $service->fillRef(new \Illuminate\Http\Request(['title' => 'Changed']), $ref, true);
        $this->assertSame(92, $updated->status_id);
        $updated = $service->fillRef(new \Illuminate\Http\Request(['status_id' => null]), $ref, true);
        $this->assertNull($updated->status_id);
    }

    public function test_upload_keeps_missing_reference_404_and_rejects_missing_or_unsuitable_publication_licence(): void
    {
        if (!class_exists(\Yarm\Phaidra\Services\PhaidraFileSettingsService::class)) {
            $this->markTestSkipped('Publication licence validation is owned by the optional Phaidra extension.');
        }
        $this->login('Admin');
        config(['yarm.upload_files' => true, 'yarm.upload_filetypes' => 'txt']);
        DB::table('licenses')->insert(['id' => 81, 'name' => 'All rights reserved', 'enabled' => 'true']);
        $file = \Illuminate\Http\UploadedFile::fake()->create('test.txt', 1);
        $this->postJson('/api/fileUpload', ['refId' => 999, 'file' => $file])->assertNotFound();
        foreach ([null, 81, 999] as $license) {
            $this->postJson('/api/fileUpload', ['refId' => 101, 'file' => $file, 'ready4Phaedra' => 'true', 'license' => $license])
                ->assertUnprocessable()->assertJsonValidationErrors('license');
        }
        $this->assertSame(3, DB::table('files')->count());
    }

    public function test_upload_rejects_a_missing_reference_without_optional_extensions(): void
    {
        $this->login('Admin');
        config(['yarm.upload_files' => true, 'yarm.upload_filetypes' => 'txt']);
        $this->postJson('/api/fileUpload', [
            'refId' => 999,
            'file' => \Illuminate\Http\UploadedFile::fake()->create('test.txt', 1),
        ])->assertNotFound();
        $this->assertSame(3, DB::table('files')->count());
    }

    public function test_private_exports_require_authentication_over_http_and_https(): void
    {
        foreach (['http', 'https'] as $scheme) {
            $this->getJson("$scheme://localhost/api/showMods/51")->assertUnauthorized();
            $this->getJson("$scheme://localhost/api/buildCustomExport?export_as=mods")->assertUnauthorized();
            $this->getJson("$scheme://localhost/api/citationFetch_data")->assertUnauthorized();
        }
    }

    public function test_legacy_custom_export_requires_browser_login_even_on_public_sites(): void
    {
        $exports = \Mockery::mock(\Yarm\Yarm\Services\ExportQueryWorkflowService::class);
        $exports->shouldNotReceive('searchData');
        $this->app->instance(\Yarm\Yarm\Services\ExportQueryWorkflowService::class, $exports);
        foreach ([true, false] as $private) {
            config(['yarm.login_obligatory' => $private]);
            foreach (['http', 'https'] as $scheme) {
                $url = $scheme . '://localhost' . route('buildCustomExport', [], false) . '?export_as=mods&field=id&search=101';
                $this->get($url)->assertRedirect(route('login'));
                $this->getJson($url)->assertUnauthorized();
            }
        }
    }

    public function test_legacy_export_redirects_session_users_to_scoped_api_with_query_intact(): void
    {
        $user = $this->login();
        $this->actingAs($user, 'web');
        $this->bindExportRenderer();
        DB::table('statuses')->insert(['id' => 93, 'name' => 'Unchecked']);
        DB::table('refs')->where('id', 102)->update(['status_id' => 93]);
        foreach ([101 => 200, 102 => 404] as $id => $status) {
            $query = http_build_query(['export_as' => 'mods', 'field' => 'id', 'criterium' => 'equal', 'search' => $id]);
            $response = $this->get(route('buildCustomExport', [], false) . '?' . $query);
            $target = $response->headers->get('Location');
            $response->assertRedirect(url('/api/buildCustomExport') . '?' . $query);
            $this->get($target)->assertStatus($status);
        }
        $query = http_build_query(['export_as' => 'mods', 'field' => 'title', 'search' => 'A & B + C']);
        $this->get(route('buildCustomExport', [], false) . '?' . $query)
            ->assertRedirect(url('/api/buildCustomExport') . '?' . $query);
    }

    public function test_public_canonical_export_excludes_unchecked_records_without_login(): void
    {
        config(['yarm.login_obligatory' => false]);
        $this->bindExportRenderer();
        DB::table('statuses')->insert(['id' => 93, 'name' => 'Unchecked']);
        DB::table('refs')->where('id', 102)->update(['status_id' => 93]);
        foreach ([101 => 200, 102 => 404, 103 => 404] as $id => $status) {
            $this->get('/api/buildCustomExport?' . http_build_query([
                'export_as' => 'mods', 'field' => 'id', 'criterium' => 'equal', 'search' => $id,
            ]))->assertStatus($status);
        }
    }

    public function test_own_editor_cannot_create_read_other_records_or_inspect_internal_tables(): void
    {
        $this->login();
        $this->postJson('/api/refs', ['title' => 'New', 'year' => '2026', 'type_id' => 37])->assertForbidden();
        $this->getJson('/api/refs/102')->assertForbidden();
        $this->getJson('/api/refs/101')->assertOk()->assertJsonPath('data.id', 101);
        $this->getJson('/api/showMods/52')->assertForbidden();
        foreach (['users', 'personal_access_tokens'] as $table) {
            $this->getJson('/api/showTableStructure/'.$table)->assertNotFound();
        }
    }

    public function test_guest_cannot_read_search_or_export(): void
    {
        $this->login('Guest');
        $this->getJson('/api/refs/101')->assertForbidden();
        $this->getJson('/api/search')->assertForbidden();
        $this->getJson('/api/showMods/51')->assertForbidden();
        $this->getJson('/api/buildCustomExport?export_as=mods')->assertForbidden();
    }

    public function test_disabled_user_cannot_read_or_export(): void
    {
        $this->login(enabled: false);
        $this->getJson('/api/showMods/51')->assertForbidden();
        $this->getJson('/api/buildCustomExport?export_as=mods')->assertForbidden();
        $this->getJson('/api/refs/101')->assertForbidden();
    }

    public function test_missing_records_return_404_in_single_and_batch_requests(): void
    {
        $this->login('Admin');
        $this->getJson('/api/refs/999')->assertNotFound();
        $this->putJson('/api/refs/999', ['title' => 'Missing'])->assertNotFound();
        $this->patchJson('/api/refs/999', ['title' => 'Missing'])->assertNotFound();
        $this->postJson('/api/refs/batch-patch', ['refs' => [['id' => 999, 'title' => 'Missing']]])
            ->assertStatus(207)->assertJsonPath('data.results.0.status', 404);
    }

    public function test_protected_fields_and_blank_titles_are_rejected_without_mutation(): void
    {
        $this->login();
        foreach (['id' => 800, 'user_id' => 1, 'created_at' => '2000-01-01', 'updated_at' => '2000-01-01', 'title' => '   '] as $field => $value) {
            $this->putJson('/api/refs/101', [$field => $value])->assertUnprocessable();
            $this->patchJson('/api/refs/101', [$field => $value])->assertUnprocessable();
        }
        $this->assertSame(2, DB::table('refs')->where('id', 101)->value('user_id'));
        $this->assertSame('Own title', DB::table('refs')->where('id', 101)->value('title'));
    }

    public function test_search_validates_fields_and_scopes_equal_year_and_group_lists(): void
    {
        $this->login();
        $this->getJson('/api/search?'.http_build_query(['search' => [['field' => 'nonexistent', 'criterium' => '=', 'term' => 'x']]]))->assertUnprocessable();
        $url = '/api/search?'.http_build_query(['search_in' => 'refs', 'library' => 'both', 'search' => [['field' => 'year', 'criterium' => 'equal', 'term' => '2026']], 'show_GroupRecords' => [701, 702]]);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', 101);
    }

    public function test_export_rejects_csv_and_handles_no_matches(): void
    {
        $this->login('Admin');
        $this->getJson('/api/buildCustomExport?export_as=csv')->assertUnprocessable();
        $this->getJson('/api/buildCustomExport?export_as=mods&field=title&criterium=equal&search=NoSuchTitle')->assertNotFound();
    }

    public function test_keep_alive_without_a_token_returns_false(): void
    {
        $this->assertFalse(\Yarm\Yarm\Http\Controllers\Api\AuthController::keepAlive(false));
    }

    public function test_public_mods_only_exposes_checked_records_when_login_is_optional(): void
    {
        config(['yarm.login_obligatory' => false]);
        $this->getJson('/api/showMods/51')->assertOk();
        $this->getJson('/api/showMods/53')->assertForbidden();
        $this->getJson('/api/showMods/999')->assertNotFound();
        $this->getJson('/api/buildCustomExport?export_as=mods&field=year&criterium=equal&search=2025')->assertNotFound();
    }

    public function test_admin_can_read_and_inspect_public_schema_over_https(): void
    {
        $this->login('Admin');
        $this->getJson('https://localhost/api/refs/102')->assertOk()->assertJsonPath('data.id', 102);
        $this->getJson('https://localhost/api/showTableStructure/refs')->assertOk();
        $this->getJson('https://localhost/api/showMods/52')->assertOk();
    }

    public function test_group_reader_needs_both_shared_ownership_and_record_membership(): void
    {
        $this->login('Editor (group records)');
        DB::table('groups')->insert(['id' => 701, 'name' => 'Shared', 'enabled' => 'true']);
        DB::table('group_user')->insert([['user_id' => 1, 'group_id' => 701], ['user_id' => 2, 'group_id' => 701]]);
        DB::table('group_ref')->where('ref_id', 102)->update(['group_id' => 701]);
        $this->getJson('/api/refs/102')->assertOk();
        $this->getJson('/api/refs/103')->assertForbidden();
        $this->getJson('/api/refs/101')->assertOk();
    }

    public function test_invalid_upload_and_file_selector_return_client_errors(): void
    {
        $this->login();
        $this->postJson('/api/fileUpload', ['refId' => 101])->assertUnprocessable();
        $this->postJson('/api/fileUpload', ['refId' => 101, 'file' => \Illuminate\Http\UploadedFile::fake()->create('payload.exe', 1)])->assertUnprocessable();
        $this->postJson('/api/fileDelete', ['refId' => 101, 'fileId' => 999, 'fileName' => 'missing.txt'])->assertNotFound();
    }

    public function test_malformed_batch_items_return_422_inside_207_without_mutating_records(): void
    {
        $this->login('Admin');
        foreach (['batch-update', 'batch-patch'] as $endpoint) {
            foreach ([5, 'invalid', null, true, []] as $item) {
                $this->postJson('/api/refs/'.$endpoint, ['refs' => [$item]])
                    ->assertStatus(207)
                    ->assertJsonPath('data.updated', 0)
                    ->assertJsonPath('data.failed', 1)
                    ->assertJsonPath('data.results.0.success', false)
                    ->assertJsonPath('data.results.0.status', 422)
                    ->assertJsonPath('data.results.0.response.status', 422);
            }
            $this->postJson('/api/refs/'.$endpoint, ['refs' => [5, ['id' => 999, 'title' => 'Missing']]])
                ->assertStatus(207)
                ->assertJsonPath('data.failed', 2)
                ->assertJsonPath('data.results.0.status', 422)
                ->assertJsonPath('data.results.1.status', 404);
            $this->postJson('/api/refs/'.$endpoint, ['refs' => []])->assertStatus(400);
        }
        $this->assertSame(3, DB::table('refs')->count());
        $this->assertSame('Own title', DB::table('refs')->where('id', 101)->value('title'));
    }

    public function test_batch_validation_errors_keep_item_status_and_hide_internal_errors(): void
    {
        $this->login();
        $this->postJson('/api/refs/batch-update', ['refs' => [['id' => 101, 'user_id' => 1]]])
            ->assertStatus(207)->assertJsonPath('data.results.0.status', 422);
        $this->postJson('/api/refs/batch-patch', ['refs' => [['title' => 'No ID']]])
            ->assertStatus(207)->assertJsonPath('data.results.0.status', 422);
    }

    public function test_expired_token_cannot_read_or_export_even_when_public_access_is_enabled(): void
    {
        $user = $this->login('Admin');
        $user->tokens()->update(['expires_at' => now()->subMinute()]);
        config(['yarm.login_obligatory' => false]);
        $this->getJson('/api/refs/101')->assertUnauthorized();
        $this->getJson('/api/showMods/51')->assertUnauthorized();
        $this->getJson('/api/buildCustomExport?export_as=mods')->assertUnauthorized();
    }

    public function test_keep_alive_extends_a_fresh_token_with_no_previous_use(): void
    {
        $user = $this->login('Admin');
        $this->getJson('/api/keepAlive')->assertOk();
        $this->assertTrue($user->tokens()->first()->expires_at->greaterThan(now()->addMinutes(119)));
    }

    public function test_admin_creation_cannot_choose_identity_or_owner_and_updates_cannot_clear_title(): void
    {
        $this->login('Admin');
        $this->postJson('/api/refs', ['id' => 800, 'title' => 'New', 'year' => '2026', 'type_id' => 37])->assertUnprocessable();
        $this->postJson('/api/refs', ['user_id' => 2, 'title' => 'New', 'year' => '2026', 'type_id' => 37])->assertUnprocessable();
        foreach (['', null] as $title) {
            $this->putJson('/api/refs/101', ['title' => $title])->assertUnprocessable();
            $this->patchJson('/api/refs/101', ['title' => $title])->assertUnprocessable();
        }
        $this->assertSame(3, DB::table('refs')->count());
    }

    public function test_exports_cannot_bypass_owner_scope_with_selected_record_ids(): void
    {
        $this->login();
        $this->getJson('/api/buildCustomExport?export_as=mods&field=year&criterium=equal&search=2025')->assertNotFound();
        $this->getJson('/api/buildCustomExport?export_as=mods&field=id&criterium=equal&search=102')->assertNotFound();
        $this->getJson('/api/buildCustomExport?export_as=mods&selected=checked&chkbox0=102')->assertNotFound();
        $this->getJson('/api/buildCustomExport?export_as=mods&group=Shared&groupaction=add')->assertUnprocessable();
        $this->getJson('/api/search?'.http_build_query(['field0' => ['missing_field'], 'criterium0' => ['='], 'search0' => ['x']]))->assertUnprocessable();
        $this->getJson('/api/search?'.http_build_query(['search' => [['field' => 'title', 'criterium' => 'invalid_operator', 'term' => 'x']]]))->assertUnprocessable();
        $this->getJson('/api/search?'.http_build_query(['show_GroupRecords' => [701, 'invalid']]))->assertUnprocessable();
    }
}
