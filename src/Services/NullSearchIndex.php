<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Contracts\SearchIndex;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Ref;

class NullSearchIndex implements SearchIndex
{
    public function enabled(): bool
    {
        return false;
    }

    public function available(): bool
    {
        return false;
    }

    public function search(SearchIndexQuery $query): array
    {
        return [];
    }

    public function indexReference(Ref $ref): void
    {
    }

    public function removeReference(Ref $ref): void
    {
    }

    public function indexFile(File $file): void
    {
    }

    public function removeFile(File $file): void
    {
    }

    public function citation(array $documentIds): string|false
    {
        return false;
    }

    public function detectedLanguage(array $documentIds): string|false
    {
        return false;
    }

    public function searchFiles(array $terms, string $language = '*', int $limit = 0): array
    {
        return [];
    }

    public function searchFileDocuments(array $terms, string $language = '*', int $limit = 0): array
    {
        return [];
    }
}
