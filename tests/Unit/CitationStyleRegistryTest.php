<?php

namespace Yarm\Yarm\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Services\CitationStyleRegistry;

class CitationStyleRegistryTest extends TestCase
{
    public function test_it_resolves_registered_styles_case_insensitively(): void
    {
        $registry = new CitationStyleRegistry();
        $registry->register('TIECK', 'tieck::styles.citation');

        $this->assertSame('tieck::styles.citation', $registry->resolve('tieck'));
        $this->assertSame('tieck::styles.citation', $registry->resolve(' Tieck '));
    }

    public function test_it_preserves_the_existing_core_view_convention_as_fallback(): void
    {
        $registry = new CitationStyleRegistry();

        $this->assertSame(
            'yarm::ydbviews.styles.format_as_chicago',
            $registry->resolve('Chicago'),
        );
    }

    public function test_later_registration_can_replace_a_legacy_style_view(): void
    {
        $registry = new CitationStyleRegistry();
        $registry->register('TIECK', 'yarm::legacy-tieck');
        $registry->register('tieck', 'tieck::styles.citation');

        $this->assertSame('tieck::styles.citation', $registry->resolve('TIECK'));
    }

    public function test_a_low_priority_legacy_registration_cannot_replace_a_package_view(): void
    {
        $registry = new CitationStyleRegistry();
        $registry->register('TIECK', 'tieck::styles.citation', priority: 100);
        $registry->register('TIECK', 'yarm::legacy-tieck', priority: -100);

        $this->assertSame('tieck::styles.citation', $registry->resolve('TIECK'));
    }
}
