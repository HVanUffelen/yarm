<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Http\Controllers\RefController;
use Yarm\Yarm\Contracts\SearchIndex;
use Yarm\Yarm\Services\DupMergeWorkflowService;
use Yarm\Yarm\Services\ApiRefWriteWorkflowService;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Services\ImportLanguageRepairService;
use Yarm\Yarm\Services\ImportMetadataExtensionService;
use Yarm\Yarm\Services\ImportPersistenceService;
use Yarm\Yarm\Services\ImportProfileService;
use Yarm\Yarm\Services\ImportNoteService;
use Yarm\Yarm\Services\ReferenceLifecycle;

class ReferenceLifecyclePathTest extends TestCase
{
    use DatabaseTransactions;

    public function test_import_update_dispatches_once_with_the_existing_reference(): void
    {
        $existingId = $this->insertReference('Existing import record');
        $profiles = Mockery::mock(ImportProfileService::class);
        $profiles->shouldReceive('profileForSource')->once()->andReturn([]);
        $profiles->shouldReceive('shouldSkipDuplicateCheck')->once()->andReturnFalse();

        $lifecycle = Mockery::mock(ReferenceLifecycle::class);
        $lifecycle->shouldReceive('persisted')->once()->withArgs(
            fn (Ref $ref, string $operation, string $origin): bool =>
                $ref->id === $existingId && $operation === 'updated' && $origin === 'import'
        );

        $service = new ImportPersistenceService(
            $profiles,
            Mockery::mock(ImportLanguageRepairService::class),
            Mockery::mock(ImportMetadataExtensionService::class),
            referenceLifecycle: $lifecycle,
        );
        $unexpected = static fn () => throw new \RuntimeException('Import update continued into create callbacks.');

        $result = $service->importData(
            ['title' => 'Existing import record'],
            'test-source',
            fn () => [(object) ['title' => 'Existing import record'], new Request],
            fn () => ['status' => 'Updated', 'ref_id' => $existingId],
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected,
        );

        $this->assertSame('Updated', $result);
    }

    public function test_rejected_import_dispatches_no_completion_action(): void
    {
        $profiles = Mockery::mock(ImportProfileService::class);
        $profiles->shouldReceive('profileForSource')->once()->andReturn([]);
        $lifecycle = Mockery::mock(ReferenceLifecycle::class);
        $lifecycle->shouldNotReceive('persisted');

        $service = new ImportPersistenceService(
            $profiles,
            Mockery::mock(ImportLanguageRepairService::class),
            Mockery::mock(ImportMetadataExtensionService::class),
            referenceLifecycle: $lifecycle,
        );
        $unexpected = static fn () => throw new \RuntimeException('Import continued after rejection.');

        $result = $service->importData(
            ['title' => ''],
            'test-source',
            fn () => [(object) ['title' => ''], new Request],
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected,
        );

        $this->assertSame(ImportPersistenceService::SKIPPED_MISSING_TITLE, $result);
    }

    public function test_import_create_dispatches_after_associated_relations_and_repairs(): void
    {
        $groupId = (int) DB::table('groups')->value('id');
        $profiles = Mockery::mock(ImportProfileService::class);
        $profiles->shouldReceive('profileForSource')->twice()->andReturn([]);
        $profiles->shouldReceive('shouldSkipDuplicateCheck')->once()->andReturnFalse();

        $languageRepair = Mockery::mock(ImportLanguageRepairService::class);
        $languageRepair->shouldReceive('repairAfterImport')->once();
        $metadataRepair = Mockery::mock(ImportMetadataExtensionService::class);
        $metadataRepair->shouldReceive('repairAfterImport')->once();
        $notes = Mockery::mock(ImportNoteService::class);
        $notes->shouldReceive('appendImporterChangeNote')->once();
        $searchIndex = Mockery::mock(SearchIndex::class);
        $searchIndex->shouldReceive('available')->once()->andReturnFalse();
        $this->app->instance(SearchIndex::class, $searchIndex);

        $lifecycle = Mockery::mock(ReferenceLifecycle::class);
        $lifecycle->shouldReceive('persisted')->once()->withArgs(
            static function (Ref $ref, string $operation, string $origin) use ($groupId): bool {
                return $operation === 'created'
                    && $origin === 'import'
                    && DB::table('group_ref')->where('ref_id', $ref->id)->where('group_id', $groupId)->exists();
            }
        );
        $service = new ImportPersistenceService(
            $profiles,
            $languageRepair,
            $metadataRepair,
            $notes,
            $lifecycle,
        );

        $result = $service->importData(
            ['title' => 'Imported lifecycle record'],
            'test-source',
            static function (): array {
                $ref = new Ref;
                $ref->forceFill([
                    'user_id' => 1,
                    'modifier_id' => 1,
                    'type_id' => 1,
                    'status_id' => 1,
                    'language_source_id' => 1,
                    'language_target_id' => 1,
                    'title' => 'Imported lifecycle record',
                    'literature' => 'true',
                    'primarytxt' => 'true',
                    'source_library' => 'test-source',
                ]);

                return [$ref, new Request];
            },
            static fn () => 200,
            static function (Ref $ref): array {
                return [$ref->save(), $ref];
            },
            static fn () => null,
            static fn () => null,
            static function ($importData, Ref $ref) use ($groupId): int {
                DB::table('group_ref')->insert([
                    'group_id' => $groupId,
                    'ref_id' => $ref->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return 200;
            },
        );

        $this->assertIsInt($result);
        $this->assertDatabaseHas('group_ref', ['group_id' => $groupId, 'ref_id' => $result]);
    }

    public function test_duplicate_merge_dispatches_merge_and_final_persisted_actions_once(): void
    {
        $retained = Mockery::mock(Ref::class)->makePartial();
        $retained->id = 42;
        $retained->shouldReceive('hash')->once()->andReturn('hash');
        $retained->shouldReceive('save')->once()->andReturnTrue();
        $retained->shouldReceive('fresh')->once()->andReturnSelf();

        $lifecycle = Mockery::mock(ReferenceLifecycle::class);
        $lifecycle->shouldReceive('merged')->once()->with($retained, 41, null);
        $lifecycle->shouldReceive('persisted')->once()->with(
            $retained,
            'updated',
            'duplicate-merge',
            [],
            [],
            null,
        );
        $this->app->instance(ReferenceLifecycle::class, $lifecycle);

        $request = new Request([
            '_ref2_id' => 41,
            'pageUrl' => '/refs',
            'new_ids' => '',
        ]);
        $destroyed = [];

        app(DupMergeWorkflowService::class)->update(
            42,
            $request,
            fn () => $retained,
            fn () => true,
            fn ($incoming) => $incoming,
            fn ($incoming) => $incoming,
            fn ($incoming, $ref) => [true, $ref, $incoming],
            fn ($incoming, $ref) => [true, $ref],
            static fn () => null,
            static fn () => null,
            static fn () => true,
            static function (int $id) use (&$destroyed): void {
                $destroyed[] = $id;
            },
        );

        $this->assertSame([41], $destroyed);
    }

    public function test_api_update_dispatches_once_after_the_final_reference_is_reloadable(): void
    {
        $searchIndex = Mockery::mock(SearchIndex::class);
        $searchIndex->shouldReceive('available')->andReturnFalse();
        $this->app->instance(SearchIndex::class, $searchIndex);
        $refId = $this->insertReference('Before API update');
        $events = [];
        app(ExtensionRegistry::class)->action(
            'reference.persisted',
            static function (array $context) use (&$events): void {
                $events[] = [
                    'context' => $context,
                    'title' => Ref::find($context['ref_id'])?->title,
                ];
            },
        );

        $service = new class extends ApiRefWriteWorkflowService {
            protected function keepAlive(): bool
            {
                return true;
            }

            protected function saveFinalReference(Ref $ref): Ref
            {
                $ref->save();
                return $ref->fresh();
            }
        };
        $request = Request::create('/api/refs/'.$refId, 'PUT', ['title' => 'After API update']);

        $response = $service->update(
            $request,
            $refId,
            static fn () => [true, null],
            static fn () => [null, true],
            static function (Request $incoming, Ref $ref): Ref {
                $ref->title = $incoming->input('title');
                return $ref;
            },
            static fn () => true,
            static fn () => null,
            static fn () => true,
            static fn () => true,
            static fn () => true,
            static fn () => true,
            static fn (Ref $ref) => $ref,
            static fn ($message, $error, $code) => ['error' => $message, 'code' => $code],
            static fn ($result, $message, $code) => ['result' => $result, 'message' => $message, 'code' => $code],
        );

        $this->assertSame(200, $response['code']);
        $this->assertCount(1, $events);
        $this->assertSame('updated', $events[0]['context']['operation']);
        $this->assertSame('api', $events[0]['context']['origin']);
        $this->assertSame('After API update', $events[0]['title']);
    }

    public function test_failed_api_validation_dispatches_no_completion_action(): void
    {
        $events = [];
        app(ExtensionRegistry::class)->action(
            'reference.persisted',
            static function (array $context) use (&$events): void {
                $events[] = $context;
            },
        );
        $service = new class extends ApiRefWriteWorkflowService {
            protected function keepAlive(): bool
            {
                return true;
            }
        };
        $unexpected = static fn () => throw new \RuntimeException('API update continued after validation failure.');

        $response = $service->update(
            Request::create('/api/refs/42', 'PUT'),
            42,
            static fn () => [false, 'invalid'],
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected,
            $unexpected,
            static fn ($message, $error, $code) => ['error' => $message, 'code' => $code],
            $unexpected,
        );

        $this->assertSame(422, $response['code']);
        $this->assertSame([], $events);
    }

    public function test_publisher_form_slot_renders_registered_content_with_form_context(): void
    {
        $this->app['view']->addNamespace('lifecycle-test', dirname(__DIR__).'/fixtures/views');
        app(ExtensionRegistry::class)->view(
            'reference.form.publisher.after',
            'lifecycle-test::publisher-slot',
        );

        $html = view('yarm::extensions.slot', [
            'slot' => 'reference.form.publisher.after',
            'ref' => (object) ['id' => 42],
            'formMode' => 'edit',
        ])->render();

        $this->assertStringContainsString('data-ref-id="42"', $html);
        $this->assertStringContainsString('data-form-mode="edit"', $html);
        $this->assertStringContainsString('authority-slot', $html);
    }

    public function test_interactive_create_and_update_dispatch_once_after_group_relations_are_saved(): void
    {
        $user = $this->actingAsAdmin();
        $now = now();
        if (!DB::table('statuses')->where('name', 'Checked')->exists()) {
            DB::table('statuses')->insert([
                'name' => 'Checked', 'enabled' => 'true',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $groupId = DB::table('groups')->value('id') ?? DB::table('groups')->insertGetId([
            'name' => 'Lifecycle test group',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $type = DB::table('types')->value('name');
        if ($type === null) {
            DB::table('types')->insert([
                'name' => 'Book Whole',
                'enabled' => 'true',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $type = 'Book Whole';
        }
        if (!DB::table('roles')->where('name', 'author')->exists()) {
            DB::table('roles')->insert([
                'name' => 'author',
                'enabled' => 'true',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $searchIndex = Mockery::mock(SearchIndex::class);
        $searchIndex->shouldReceive('available')->twice()->andReturnFalse();
        $this->app->instance(SearchIndex::class, $searchIndex);

        $events = [];
        app(ExtensionRegistry::class)->action(
            'reference.persisted',
            static function (array $context) use (&$events, $groupId): void {
                $events[] = [
                    'context' => $context,
                    'has_group' => DB::table('group_ref')
                        ->where('ref_id', $context['ref_id'])
                        ->where('group_id', $groupId)
                        ->exists(),
                ];
            },
        );

        $result = RefController::store(new Request([
            'type_id' => $type,
            'title' => 'Interactive lifecycle record',
            'year' => 2026,
            'literature' => 'true',
            'primarytxt' => 'true',
            'group_ids' => [$groupId],
            'author_surname' => ['Lifecycle Author'],
            'author_first_name' => ['Alice'],
            'new_ids' => '',
        ]), true);

        $this->assertIsArray($result);
        $this->assertInstanceOf(Ref::class, $result[0]);
        $this->assertSame($user->id, $result[0]->user_id);
        $this->assertSame(
            (int) DB::table('statuses')->where('name', 'Checked')->value('id'),
            (int) $result[0]->fresh()->status_id,
        );
        $this->assertCount(1, $events);
        $this->assertSame('created', $events[0]['context']['operation']);
        $this->assertSame('interactive', $events[0]['context']['origin']);
        $this->assertTrue($events[0]['has_group']);

        $preselectedId = DB::table('groups')->insertGetId(['name' => 'Removable preferred group', 'enabled' => 'true']);
        DB::table('group_user')->insert(['user_id' => $user->id, 'group_id' => $preselectedId, 'preselected' => 'true']);
        $result[0]->groups()->attach($preselectedId);

        app(RefController::class)->update(Request::create('/refs/'.$result[0]->id, 'PUT', [
            'submitButton_Edit' => 'Edit',
            'type_id' => $type,
            'title' => 'Updated interactive lifecycle record',
            'year' => 2026,
            'literature' => 'true',
            'primarytxt' => 'true',
            'group_ids' => [$groupId],
            'author_surname' => ['Lifecycle Author'],
            'author_first_name' => ['Alice'],
        ]), $result[0]->id);

        $this->assertCount(2, $events);
        $this->assertSame('updated', $events[1]['context']['operation']);
        $this->assertSame('interactive', $events[1]['context']['origin']);
        $this->assertTrue($events[1]['has_group']);
        $this->assertDatabaseMissing('group_ref', ['ref_id' => $result[0]->id, 'group_id' => $preselectedId]);
        $this->assertSame([$groupId], $result[0]->fresh()->groups()->pluck('groups.id')->all());
        $this->assertSame(
            'Updated interactive lifecycle record',
            Ref::find($result[0]->id)?->title,
        );
    }

    private function insertReference(string $title): int
    {
        $now = now();

        return (int) DB::table('refs')->insertGetId([
            'user_id' => 1,
            'modifier_id' => 1,
            'type_id' => 1,
            'status_id' => 1,
            'language_target_id' => 1,
            'title' => $title,
            'year' => 2026,
            'edition' => 1,
            'literature' => 'true',
            'primarytxt' => 'true',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function actingAsAdmin(): User
    {
        $now = now();
        $user = User::query()->forceCreate([
            'name' => 'Lifecycle Tester',
            'email' => 'lifecycle-'.uniqid().'@example.test',
            'email_verified_at' => $now,
            'password' => Hash::make('test-password'),
            'enabled' => 'true',
        ]);
        $roleId = DB::table('roles4users')->where('slug', 'admin')->value('id');
        if ($roleId === null) {
            $roleId = DB::table('roles4users')->insertGetId([
                'slug' => 'admin',
                'role' => 'Admin',
                'permissions' => '{"admin":true,"create-ref":true,"update-ref":true}',
                'enabled' => 'true',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        DB::table('roles4user_user')->insert([
            'user_id' => $user->id,
            'roles4user_id' => $roleId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->actingAs($user);

        return $user;
    }
}
