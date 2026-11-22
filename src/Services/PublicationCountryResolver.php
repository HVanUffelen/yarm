<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Ref;

/** @deprecated Use the general PlaceCountryResolver service. */
class PublicationCountryResolver
{
    public function resolve(Ref $ref): array
    {
        return app(PlaceCountryResolver::class)->resolvePublication($ref);
    }

    /** Compatibility projection: unresolved evidence must not select a country group. */
    public function countries(Ref $ref): array
    {
        $result = $this->resolve($ref);
        return $result['status'] === 'resolved' ? $result['countries'] : [];
    }
}
