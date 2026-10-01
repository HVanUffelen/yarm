<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Contracts\SearchIndex;
use Yarm\Yarm\Services\DupMergeWorkflowService;
use Yarm\Yarm\Services\ApiRefWriteWorkflowService;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Services\ImportLanguageRepairService;
use Yarm\Yarm\Services\ImportMetadataExtensionService;
use Yarm\Yarm\Services\ImportPersistenceService;
use Yarm\Yarm\Services\ImportProfileService;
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

        $this->assertSame(403, $response['code']);
        $this->assertSame([], $events);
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
}
