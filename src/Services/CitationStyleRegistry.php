<?php

namespace Yarm\Yarm\Services;

use InvalidArgumentException;

class CitationStyleRegistry
{
    /** @var array<string, array{view: string, priority: int}> */
    private array $views = [];

    public function register(string $style, string $view, int $priority = 0): void
    {
        $key = $this->normalize($style);
        $view = trim($view);

        if ($key === '') {
            throw new InvalidArgumentException('A citation style name is required.');
        }

        if ($view === '') {
            throw new InvalidArgumentException('A citation style view is required.');
        }

        $existing = $this->views[$key] ?? null;

        if ($existing !== null && $existing['priority'] > $priority) {
            return;
        }

        $this->views[$key] = [
            'view' => $view,
            'priority' => $priority,
        ];
    }

    public function resolve(?string $style): string
    {
        $key = $this->normalize((string) $style);

        if ($key === '') {
            $key = 'yarm';
        }

        return $this->views[$key]['view'] ?? 'yarm::ydbviews.styles.format_as_'.$key;
    }

    private function normalize(string $style): string
    {
        return strtolower(trim($style));
    }
}
