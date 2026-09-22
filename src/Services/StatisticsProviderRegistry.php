<?php

namespace Yarm\Yarm\Services;

class StatisticsProviderRegistry
{
    /** @var array<string, array<int, array{provider: callable, priority: int, order: int}>> */
    private array $providers = [];

    private int $order = 0;

    public function register(string $context, callable $provider, int $priority = 0): void
    {
        $this->providers[$context][] = ['provider' => $provider, 'priority' => $priority, 'order' => $this->order++];
    }

    public function enrich(string $context, array $statistics): array
    {
        $providers = $this->providers[$context] ?? [];
        usort($providers, static fn (array $left, array $right): int =>
            $right['priority'] <=> $left['priority'] ?: $left['order'] <=> $right['order']
        );

        foreach ($providers as $entry) {
            $statistics = ($entry['provider'])($statistics);
        }

        return $statistics;
    }
}
