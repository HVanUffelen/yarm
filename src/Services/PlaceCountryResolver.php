<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Ref;

/** Read-only local authority lookup, independent of importer and group policy. */
class PlaceCountryResolver
{
    public function resolve(Place $place): array
    {
        $countries = trim((string) $place->country) === '' ? [] : [trim((string) $place->country)];
        $extensions = app(ExtensionRegistry::class);
        $countries = $extensions->apply('place.country-tokens', $countries, $place);
        // Compatibility with extensions using the original importer-specific hook.
        $countries = $extensions->apply('import.place-country-tokens', $countries, $place);
        $countries = array_values(array_unique(array_filter(array_map(static fn ($country) => mb_strtolower(trim((string) $country)), $countries))));
        $status = count($countries) > 1 ? 'ambiguous' : ($countries === [] ? 'missing' : 'resolved');
        return $this->result($status, $countries, match ($status) {
            'missing' => 'country_not_recorded', 'ambiguous' => 'conflicting_country_evidence', default => 'country_identified',
        }, 'place_authority', $place->getKey() === null ? [] : [(int) $place->getKey()])
            + ['source' => $place->name, 'source_country' => $place->country];
    }

    public function resolveName(?string $name): array
    {
        $name = trim((string) $name);
        if ($name === '') return $this->result('missing', [], 'place_not_supplied', 'exact_name') + ['source' => $name];
        $places = Place::where('name', $name)->orderBy('id')->get();
        if ($places->isEmpty()) return $this->result('missing', [], 'place_not_found', 'exact_name') + ['source' => $name];
        $result = $this->combine($places->map(fn ($place) => $this->resolve($place))->all(), 'exact_name');
        if (count($result['countries']) > 1) {
            $result['status'] = 'ambiguous';
            $result['reason'] = 'conflicting_country_evidence';
        }
        $result['source'] = $name;
        return $result;
    }

    /** Reference publication context only; original-publication links are separate. */
    public function resolvePublication(Ref $ref): array
    {
        $linked = $ref->relationLoaded('places') ? $ref->places : ($ref->exists ? $ref->places()->get() : collect());
        if ($linked->isNotEmpty()) {
            return $this->combine($linked->map(fn ($place) => $this->resolve($place))->all(), 'publication_place_links');
        }
        $parts = preg_split('/\s*(?:;|\/|\s[\x{2013}\x{2014}-]\s)\s*/u', trim((string) $ref->place), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        if ($parts === []) return $this->result('missing', [], 'place_not_supplied', 'publication_place_text');
        return $this->combine(array_map(fn ($part) => $this->resolveName($part), $parts), 'publication_place_text');
    }

    private function combine(array $components, string $basis): array
    {
        $countries = array_values(array_unique(array_merge(...array_column($components, 'countries'))));
        $placeIds = array_values(array_unique(array_merge(...array_column($components, 'place_ids'))));
        $statuses = array_column($components, 'status');
        $status = in_array('ambiguous', $statuses, true) ? 'ambiguous' : (in_array('missing', $statuses, true) ? 'missing' : 'resolved');
        return $this->result($status, $countries, match ($status) {
            'missing' => 'incomplete_country_evidence', 'ambiguous' => 'conflicting_country_evidence', default => 'country_identified',
        }, $basis, $placeIds) + ['components' => $components];
    }

    private function result(string $status, array $countries, string $reason, string $basis, array $placeIds = []): array
    {
        return ['status' => $status, 'countries' => $countries, 'reason' => $reason, 'basis' => $basis, 'place_ids' => $placeIds];
    }
}
