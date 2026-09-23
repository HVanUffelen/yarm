<?php

namespace Yarm\Yarm\Contracts;

interface LanguageDetector
{
    public function available(): bool;

    public function infer(array $texts): array;
}
