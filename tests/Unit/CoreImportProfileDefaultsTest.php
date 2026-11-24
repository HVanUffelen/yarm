<?php

namespace Yarm\Yarm\Tests\Unit;

use PHPUnit\Framework\TestCase;

class CoreImportProfileDefaultsTest extends TestCase
{
    public function test_core_only_defines_the_neutral_general_profile(): void
    {
        $config = require __DIR__.'/../../src/config/yarm-import.php';

        $this->assertSame(['general'], array_keys($config['profiles']));
        $this->assertTrue($config['profiles']['general']['keyword_import']);
        $this->assertSame([], $config['duplicate_check']['source_library_id_patterns']);

        $encoded = json_encode($config, JSON_THROW_ON_ERROR);
        foreach (['BNTL', 'JMM', 'NLF', 'DNB', 'UBW'] as $catalog) {
            $this->assertStringNotContainsString($catalog, $encoded);
        }
    }
}
