<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Ref;

class ReferenceLifecycle
{
    public function __construct(private ExtensionRegistry $extensions)
    {
    }

    public function persisted(
        Ref $ref,
        string $operation,
        string $origin,
        array $changedFields = [],
        array $changedRelations = [],
        ?int $actorId = null,
        ?string $correlationId = null
    ): void {
        $this->extensions->dispatch('reference.persisted', [
            'ref_id' => (int) $ref->id,
            'operation' => $operation,
            'origin' => $origin,
            'changed_fields' => array_values(array_unique($changedFields)),
            'changed_relations' => array_values(array_unique($changedRelations)),
            'actor_id' => $actorId,
            'correlation_id' => $correlationId,
        ]);
    }

    public function merged(Ref $retained, int $retiredId, ?int $actorId = null): void
    {
        $this->extensions->dispatch('reference.merged', [
            'retained_ref_id' => (int) $retained->id,
            'retired_ref_id' => $retiredId,
            'actor_id' => $actorId,
        ]);
    }
}
