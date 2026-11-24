<?php

namespace Yarm\Yarm\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Services\ReferenceLifecycle;

class ReferenceLifecycleTest extends TestCase
{
    public function test_core_lifecycle_remains_operational_without_extension_subscribers(): void
    {
        $ref = new Ref;
        $ref->id = 42;
        $lifecycle = new ReferenceLifecycle(new ExtensionRegistry);

        $lifecycle->persisted($ref, 'created', 'interactive');
        $lifecycle->persisted($ref, 'updated', 'import');
        $lifecycle->merged($ref, 41);

        $this->assertSame(42, $ref->id);
    }

    public function test_it_dispatches_stable_persisted_and_merge_contexts(): void
    {
        $extensions = new ExtensionRegistry;
        $events = [];
        $extensions->action('reference.persisted', static function (array $context) use (&$events): void {
            $events['persisted'] = $context;
        });
        $extensions->action('reference.merged', static function (array $context) use (&$events): void {
            $events['merged'] = $context;
        });

        $ref = new Ref;
        $ref->id = 42;
        $lifecycle = new ReferenceLifecycle($extensions);
        $lifecycle->persisted($ref, 'updated', 'api', ['title', 'title'], ['names'], 7, 'request-1');
        $lifecycle->merged($ref, 41, 7);

        $this->assertSame([
            'ref_id' => 42,
            'operation' => 'updated',
            'origin' => 'api',
            'changed_fields' => ['title'],
            'changed_relations' => ['names'],
            'actor_id' => 7,
            'correlation_id' => 'request-1',
        ], $events['persisted']);
        $this->assertSame([
            'retained_ref_id' => 42,
            'retired_ref_id' => 41,
            'actor_id' => 7,
        ], $events['merged']);
    }
}
