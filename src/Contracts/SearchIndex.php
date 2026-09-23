<?php

namespace Yarm\Yarm\Contracts;

use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\SearchIndexQuery;

interface SearchIndex
{
    public function enabled(): bool;

    public function available(): bool;

    public function search(SearchIndexQuery $query): array;

    public function indexReference(Ref $ref): void;

    public function removeReference(Ref $ref): void;

    public function indexFile(File $file): void;

    public function removeFile(File $file): void;

    public function citation(array $documentIds): string|false;

    public function detectedLanguage(array $documentIds): string|false;

    public function searchFiles(array $terms, string $language = '*', int $limit = 0): array;

    public function searchFileDocuments(array $terms, string $language = '*', int $limit = 0): array;
}
