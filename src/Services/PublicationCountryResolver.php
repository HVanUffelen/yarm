<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Ref;

/** Local authority lookup only; no geocoding or guessed city/country lists. */
class PublicationCountryResolver
{
    public function countries(Ref $ref): array
    {
        $linked = $ref->exists ? $ref->places()->get() : collect();
        if ($linked->isNotEmpty()) {
            $countries = [];
            foreach ($linked as $place) {
                $tokens = $this->forPlace($place);
                if (count($tokens) !== 1) return [];
                $countries = array_merge($countries, $tokens);
            }
            return array_values(array_unique($countries));
        }
        $parts = preg_split('/\s*(?:;|\/|\s[\x{2013}\x{2014}-]\s)\s*/u', trim((string) $ref->place), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $countries = [];
        foreach ($parts as $part) {
            $places = Place::where('name', $part)->get();
            if ($places->isEmpty()) return [];
            $resolved = [];
            foreach ($places as $place) {
                $tokens = $this->forPlace($place);
                if (count($tokens) !== 1) return [];
                $resolved = array_merge($resolved, $tokens);
            }
            $resolved = array_values(array_unique($resolved));
            if (count($resolved) !== 1) return [];
            $countries = array_merge($countries, $resolved);
        }
        return array_values(array_unique($countries));
    }

    private function forPlace(Place $place): array
    {
        $tokens = trim((string) $place->country) === '' ? [] : [trim((string) $place->country)];
        $tokens = app(ExtensionRegistry::class)->apply('import.place-country-tokens', $tokens, $place);
        return array_values(array_unique(array_filter(array_map(static fn ($token) => mb_strtolower(trim((string) $token)), $tokens))));
    }
}
