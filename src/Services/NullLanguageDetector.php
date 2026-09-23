<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Contracts\LanguageDetector;

class NullLanguageDetector implements LanguageDetector
{
    public function available(): bool
    {
        return false;
    }

    public function infer(array $texts): array
    {
        return array_fill(0, count($texts), ['status' => 'unavailable']);
    }
}
