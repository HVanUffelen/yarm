<?php

namespace Yarm\Yarm\Services;

class ExtensionRegistry
{
    private array $capabilities = [];
    private array $filters = [];
    private array $handlers = [];
    private array $actions = [];
    private array $relations = [];
    private array $views = [];
    private array $installerPublishers = [];
    private array $assetPublishers = [];

    public function enable(string $capability, array $options = []): void
    {
        $this->capabilities[$capability] = $options;
    }

    public function enabled(string $capability): bool
    {
        return array_key_exists($capability, $this->capabilities);
    }

    public function option(string $capability, string $key, mixed $default = null): mixed
    {
        return $this->capabilities[$capability][$key] ?? $default;
    }

    public function filter(string $hook, callable $callback, int $priority = 0): void
    {
        $this->filters[$hook][] = compact('callback', 'priority');
    }

    public function apply(string $hook, mixed $value, mixed ...$arguments): mixed
    {
        foreach ($this->ordered($this->filters[$hook] ?? []) as $entry) {
            $value = ($entry['callback'])($value, ...$arguments);
        }

        return $value;
    }

    public function handle(string $hook, callable $callback, int $priority = 0): void
    {
        $this->handlers[$hook][] = compact('callback', 'priority');
    }

    public function first(string $hook, mixed ...$arguments): mixed
    {
        foreach ($this->ordered($this->handlers[$hook] ?? []) as $entry) {
            $result = ($entry['callback'])(...$arguments);
            if ($result !== null) {
                return $result;
            }
        }

        return null;
    }

    public function action(string $hook, callable $callback, int $priority = 0): void
    {
        $this->actions[$hook][] = compact('callback', 'priority');
    }

    public function dispatch(string $hook, mixed ...$arguments): void
    {
        foreach ($this->ordered($this->actions[$hook] ?? []) as $entry) {
            ($entry['callback'])(...$arguments);
        }
    }

    public function relation(string $relation): void
    {
        $this->relations[$relation] = true;
    }

    public function relations(): array
    {
        return array_keys($this->relations);
    }

    public function view(string $slot, string $view, int $priority = 0): void
    {
        $this->views[$slot][] = ['view' => $view, 'priority' => $priority];
    }

    public function views(string $slot): array
    {
        return array_column($this->ordered($this->views[$slot] ?? []), 'view');
    }

    public function publisher(string $provider, string $tag): void
    {
        $this->installerPublisher($provider, $tag);
    }

    public function publishers(): array
    {
        return $this->installerPublishers();
    }

    public function installerPublisher(string $provider, string $tag): void
    {
        $this->installerPublishers[$provider . ':' . $tag] = compact('provider', 'tag');
    }

    public function installerPublishers(): array
    {
        return array_values($this->installerPublishers);
    }

    public function assetPublisher(string $provider, string $tag): void
    {
        $this->assetPublishers[$provider . ':' . $tag] = compact('provider', 'tag');
    }

    public function assetPublishers(): array
    {
        return array_values($this->assetPublishers);
    }

    private function ordered(array $entries): array
    {
        usort($entries, static fn (array $left, array $right): int => $left['priority'] <=> $right['priority']);

        return $entries;
    }
}
