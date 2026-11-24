<?php

namespace Yarm\Yarm\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Services\CitationStyleRegistry;

class CitationStyleRegistryTest extends TestCase
{
    public function test_it_resolves_registered_styles_case_insensitively(): void
    {
        $registry = new CitationStyleRegistry();
        $registry->register('CUSTOM', 'example::styles.citation');

        $this->assertSame('example::styles.citation', $registry->resolve('custom'));
        $this->assertSame('example::styles.citation', $registry->resolve(' Custom '));
    }

    public function test_it_preserves_the_existing_core_view_convention_as_fallback(): void
    {
        $registry = new CitationStyleRegistry();

        $this->assertSame(
            'yarm::ydbviews.styles.format_as_chicago',
            $registry->resolve('Chicago'),
        );
    }

    public function test_later_registration_can_replace_an_existing_style_view(): void
    {
        $registry = new CitationStyleRegistry();
        $registry->register('CUSTOM', 'example::styles.first');
        $registry->register('custom', 'example::styles.second');

        $this->assertSame('example::styles.second', $registry->resolve('CUSTOM'));
    }

    public function test_a_low_priority_registration_cannot_replace_a_high_priority_view(): void
    {
        $registry = new CitationStyleRegistry();
        $registry->register('CUSTOM', 'example::styles.high', priority: 100);
        $registry->register('CUSTOM', 'example::styles.low', priority: -100);

        $this->assertSame('example::styles.high', $registry->resolve('CUSTOM'));
    }
}
