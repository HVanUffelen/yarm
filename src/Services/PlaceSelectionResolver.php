<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\PlaceRefs2GeoPlaces;

class PlaceSelectionResolver
{
    public function resolve(?string $source): ?Place
    {
        $source = trim((string) $source);
        if ($source === '') return null;

        $exact = Place::query()->where('name', $source)->limit(2)->get();
        if ($exact->count() === 1) return $exact->first();
        if ($exact->count() > 1) return null;

        $targets = PlaceRefs2GeoPlaces::query()->where('placeOriginal', $source)
            ->whereNotNull('placeEnglish')->where('placeEnglish', '<>', '')
            ->distinct()->pluck('placeEnglish');
        if ($targets->count() !== 1) return null;

        $mapped = Place::query()->where('name', $targets->first())->limit(2)->get();
        return $mapped->count() === 1 ? $mapped->first() : null;
    }
}
