<?php

namespace Yarm\Yarm\Contracts;

/** Retrieval only: implementations must not update people or assert equivalence. */
interface AuthorityRecordLookup
{
    /**
     * Return status, requested/canonical IDs, data and retrieval provenance.
     * Snapshot providers can implement the same contract without changing consumers.
     */
    public function lookup(string $identifier, bool $refresh = false): array;
}
