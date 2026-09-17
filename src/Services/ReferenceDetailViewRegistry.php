<?php

namespace Yarm\Yarm\Services;

use InvalidArgumentException;
use UnexpectedValueException;

class ReferenceDetailViewRegistry
{
    /**
     * @var array<string, array{key: string, view: string, supports: callable, enrich: callable|null, priority: int, order: int}>
     */
    private array $profiles = [];

    private int $registrationOrder = 0;

    public function __construct(
        private readonly string $fallbackView = 'yarm::ydbviews.details.details',
    ) {
    }

    /**
     * Register a reference presentation profile.
     *
     * The support callback receives the reference and prepared presentation
     * data. The optional enrichment callback receives the same arguments and
     * must return the data array that should be passed to the selected view.
     */
    public function register(
        string $key,
        string $view,
        callable $supports,
        ?callable $enrich = null,
        int $priority = 0,
    ): void {
        $key = trim($key);
        $view = trim($view);

        if ($key === '') {
            throw new InvalidArgumentException('A reference detail profile key is required.');
        }

        if ($view === '') {
            throw new InvalidArgumentException('A reference detail view is required.');
        }

        $this->profiles[$key] = [
            'key' => $key,
            'view' => $view,
            'supports' => $supports,
            'enrich' => $enrich,
            'priority' => $priority,
            'order' => ++$this->registrationOrder,
        ];
    }

    /**
     * @return array{0: string, 1: array<mixed>, 2: string|null}
     */
    public function resolve(object $reference, array $data = []): array
    {
        $profiles = array_values($this->profiles);

        usort($profiles, static function (array $left, array $right): int {
            return [$right['priority'], $right['order']] <=> [$left['priority'], $left['order']];
        });

        foreach ($profiles as $profile) {
            if (! ($profile['supports'])($reference, $data)) {
                continue;
            }

            if ($profile['enrich'] !== null) {
                $data = ($profile['enrich'])($reference, $data);

                if (! is_array($data)) {
                    throw new UnexpectedValueException(
                        "Reference detail profile [{$profile['key']}] must return presentation data as an array."
                    );
                }
            }

            return [$profile['view'], $data, $profile['key']];
        }

        return [$this->fallbackView, $data, null];
    }
}
