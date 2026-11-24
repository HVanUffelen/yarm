<?php

namespace Yarm\Yarm\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Services\NameAuthorityIdentifierRegistry;

class NameAuthorityIdentifierRegistryTest extends TestCase
{
    public function test_optional_packages_can_register_authority_identifier_sources(): void
    {
        $registry = new NameAuthorityIdentifierRegistry;
        $registry->register('EXTERNAL_id', 'SOURCE', 'PREFIX');

        $this->assertSame([
            'EXTERNAL_id' => [
                'field' => 'EXTERNAL_id',
                'viaf_source' => 'SOURCE',
                'content_prefix' => 'PREFIX',
                'extract_from' => 'content',
                'priority' => 0,
            ],
        ], $registry->all());
    }

    public function test_higher_priority_sources_are_checked_first(): void
    {
        $registry = new NameAuthorityIdentifierRegistry;
        $registry->register('SECOND_id', 'SECOND', 'SECOND');
        $registry->register('FIRST_id', 'FIRST', 'FIRST', priority: 100);

        $this->assertSame(['FIRST_id', 'SECOND_id'], array_keys($registry->all()));
    }

    public function test_registration_requires_complete_source_metadata(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new NameAuthorityIdentifierRegistry)->register('EXTERNAL_id', '', 'PREFIX');
    }
}
