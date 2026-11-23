<?php

namespace Yarm\Yarm\Services;

class GndIdentifier
{
    public static function normalize(string $value): ?string
    {
        $value = trim($value);
        $id = '(?:[0-9]{7,12}[0-9Xx]|[0-9]{6,9}-[0-9Xx])';
        if (preg_match('~^(?:https?://d-nb\.info/gnd/|\(DE-588\)|DNB\|)?('.$id.')$~D', $value, $match)) {
            return strtoupper($match[1]);
        }
        // Known legacy VIAF composite. Never select an arbitrary first number
        // or normalize disagreeing identifiers to a guessed person identity.
        if (preg_match('~^('.$id.')\s+https?://d-nb\.info/gnd/('.$id.')(?:\s+\(DE-101\)?)?$~D', $value, $match)
            && strtoupper($match[1]) === strtoupper($match[2])) {
            return strtoupper($match[1]);
        }
        return null;
    }
}
