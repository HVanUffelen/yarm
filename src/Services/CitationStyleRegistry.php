<?php

namespace Yarm\Yarm\Services;

use InvalidArgumentException;

class CitationStyleRegistry
{
    /** @var array<string, string> */
    private array $views = [];

    public function register(string $style, string $view): void
    {
        $key = $this->normalize($style);
        $view = trim($view);

        if ($key === '') {
            throw new InvalidArgumentException('A citation style name is required.');
        }

        if ($view === '') {
            throw new InvalidArgumentException('A citation style view is required.');
        }

        $this->views[$key] = $view;
    }

    public function resolve(?string $style): string
    {
        $key = $this->normalize((string) $style);

        if ($key === '') {
            $key = 'yarm';
        }

        return $this->views[$key] ?? 'yarm::ydbviews.styles.format_as_'.$key;
    }

    private function normalize(string $style): string
    {
        return strtolower(trim($style));
    }
}
