<?php

namespace Yarm\Yarm\Services;

use InvalidArgumentException;

class ImportProfileRegistry
{
    /** @var array<string, array<mixed>> */
    private array $profiles = [];

    /** @var array<string, int> */
    private array $priorities = [];

    /**
     * @param  array<string, array<mixed>>  $profiles
     */
    public function __construct(array $profiles = [])
    {
        $this->registerMany($profiles);
    }

    /**
     * Register a source import profile supplied by core or an optional package.
     * A higher-priority definition cannot be replaced by a lower-priority one.
     * Definitions at the same priority use the most recent registration.
     *
     * @param  array<mixed>  $profile
     */
    public function register(string $key, array $profile, int $priority = 0): void
    {
        $key = trim($key);

        if ($key === '') {
            throw new InvalidArgumentException('An import profile key is required.');
        }

        if (($this->priorities[$key] ?? PHP_INT_MIN) > $priority) {
            return;
        }

        $this->profiles[$key] = $profile;
        $this->priorities[$key] = $priority;
    }

    /**
     * @param  array<string, array<mixed>>  $profiles
     */
    public function registerMany(array $profiles, int $priority = 0): void
    {
        foreach ($profiles as $key => $profile) {
            if (! is_array($profile)) {
                throw new InvalidArgumentException("Import profile [{$key}] must be an array.");
            }

            $this->register((string) $key, $profile, $priority);
        }
    }

    /** @return array<string, array<mixed>> */
    public function all(): array
    {
        return $this->profiles;
    }
}
