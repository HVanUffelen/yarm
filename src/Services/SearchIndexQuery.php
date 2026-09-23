<?php

namespace Yarm\Yarm\Services;

final readonly class SearchIndexQuery
{
    public function __construct(
        public array $fields,
        public array $criteria,
        public array $values,
        public string $scope,
        public int $limit = 20,
    ) {
    }
}
