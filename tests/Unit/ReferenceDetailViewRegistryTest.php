<?php

namespace Yarm\Yarm\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Services\ReferenceDetailViewRegistry;

class ReferenceDetailViewRegistryTest extends TestCase
{
    public function test_it_returns_the_standard_view_when_no_profile_matches(): void
    {
        $registry = new ReferenceDetailViewRegistry();

        [$view, $data, $profile] = $registry->resolve((object) ['id' => 1], ['title' => 'Test']);

        $this->assertSame('yarm::ydbviews.details.details', $view);
        $this->assertSame(['title' => 'Test'], $data);
        $this->assertNull($profile);
    }

    public function test_it_selects_the_highest_priority_matching_profile(): void
    {
        $registry = new ReferenceDetailViewRegistry();
        $registry->register('lower', 'package::lower', static fn (): bool => true, priority: 10);
        $registry->register('higher', 'package::higher', static fn (): bool => true, priority: 20);

        [$view, , $profile] = $registry->resolve((object) ['id' => 1]);

        $this->assertSame('package::higher', $view);
        $this->assertSame('higher', $profile);
    }

    public function test_a_matching_profile_can_enrich_presentation_data(): void
    {
        $reference = (object) ['id' => 42];
        $registry = new ReferenceDetailViewRegistry();
        $registry->register(
            key: 'custom',
            view: 'package::details',
            supports: static fn (object $candidate, array $data): bool =>
                $candidate->id === 42 && $data['enabled'],
            enrich: static fn (object $candidate, array $data): array => [
                ...$data,
                'presentation_reference_id' => $candidate->id,
            ],
        );

        [$view, $data, $profile] = $registry->resolve($reference, ['enabled' => true]);

        $this->assertSame('package::details', $view);
        $this->assertSame('custom', $profile);
        $this->assertSame(42, $data['presentation_reference_id']);
    }

    public function test_registering_the_same_key_replaces_the_previous_profile(): void
    {
        $registry = new ReferenceDetailViewRegistry();
        $registry->register('custom', 'package::old', static fn (): bool => true);
        $registry->register('custom', 'package::new', static fn (): bool => true);

        [$view] = $registry->resolve((object) ['id' => 1]);

        $this->assertSame('package::new', $view);
    }
}
