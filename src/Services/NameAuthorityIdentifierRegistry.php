<?php

namespace Yarm\Yarm\Services;

use InvalidArgumentException;

class NameAuthorityIdentifierRegistry
{
    /** @var array<string, array{field: string, viaf_source: string, content_prefix: string, extract_from: string, priority: int}> */
    private array $identifiers = [];

    public function register(
        string $field,
        string $viafSource,
        string $contentPrefix,
        string $extractFrom = 'content',
        int $priority = 0,
    ): void
    {
        $field = trim($field);
        $viafSource = trim($viafSource);
        $contentPrefix = trim($contentPrefix);
        $extractFrom = trim($extractFrom);

        if ($field === '' || $viafSource === '' || $contentPrefix === '' || !in_array($extractFrom, ['content', 'nsid'], true)) {
            throw new InvalidArgumentException('Authority identifier registration requires a field, VIAF source, and content prefix.');
        }

        $this->identifiers[$field] = [
            'field' => $field,
            'viaf_source' => $viafSource,
            'content_prefix' => $contentPrefix,
            'extract_from' => $extractFrom,
            'priority' => $priority,
        ];
    }

    /** @return array<string, array{field: string, viaf_source: string, content_prefix: string, extract_from: string, priority: int}> */
    public function all(): array
    {
        $identifiers = $this->identifiers;
        uasort(
            $identifiers,
            static fn (array $left, array $right): int => $right['priority'] <=> $left['priority']
        );

        return $identifiers;
    }
}
