<?php

namespace Yarm\Yarm\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Services\ImportProfileRegistry;

class ImportProfileRegistryTest extends TestCase
{
    public function test_it_registers_profiles_from_multiple_providers(): void
    {
        $registry = new ImportProfileRegistry([
            'general' => ['keyword_import' => true],
        ]);

        $registry->register('CATALOG', ['source_library' => 'External catalog']);

        $this->assertSame([
            'general' => ['keyword_import' => true],
            'CATALOG' => ['source_library' => 'External catalog'],
        ], $registry->all());
    }

    public function test_higher_priority_registration_is_preserved(): void
    {
        $registry = new ImportProfileRegistry;
        $registry->register('CATALOG', ['source_library' => 'Package'], priority: 100);
        $registry->register('CATALOG', ['source_library' => 'Core'], priority: 0);

        $this->assertSame('Package', $registry->all()['CATALOG']['source_library']);
    }

    public function test_same_priority_registration_replaces_the_profile(): void
    {
        $registry = new ImportProfileRegistry;
        $registry->register('CATALOG', ['source_library' => 'Old']);
        $registry->register('CATALOG', ['source_library' => 'New']);

        $this->assertSame('New', $registry->all()['CATALOG']['source_library']);
    }

    public function test_it_rejects_an_empty_profile_key(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ImportProfileRegistry)->register(' ', []);
    }
}
