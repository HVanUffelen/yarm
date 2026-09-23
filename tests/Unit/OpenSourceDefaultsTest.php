<?php

namespace Yarm\Yarm\Tests\Unit;

use PHPUnit\Framework\TestCase;

class OpenSourceDefaultsTest extends TestCase
{
    public function test_core_configuration_and_runtime_views_have_no_partner_defaults(): void
    {
        $package = dirname(__DIR__, 2);
        $files = [
            $package.'/src/config/yarm.php',
            $package.'/src/views/layouts/app.blade.php',
            $package.'/src/routes/web.php',
            $package.'/README_QUEUE_WORKER.md',
        ];

        $contents = implode("\n", array_map(
            static fn (string $file): string => file_get_contents($file),
            $files,
        ));

        foreach ([
            'removed-host.invalid',
            'removed-host.invalid',
            'removed-host.invalid',
            'removed-host.invalid',
            'herbert.van-uffelen@univie.ac.at',
            'removed-installation',
            'removed-installation',
            'removed-installation',
        ] as $deploymentValue) {
            $this->assertStringNotContainsString($deploymentValue, $contents);
        }

        $config = file_get_contents($package.'/src/config/yarm.php');
        $this->assertStringNotContainsString("'phaidra_api'", $config);
        $this->assertStringNotContainsString("'voyant_url'", $config);
        $this->assertStringNotContainsString("'voyant_input_url'", $config);

        foreach (glob($package.'/src/Includes/xsl/*.xsl') as $stylesheet) {
            $this->assertStringNotContainsString(
                'removed-host.invalid',
                file_get_contents($stylesheet),
            );
        }
    }

    public function test_core_language_catalogs_do_not_duplicate_package_owned_text(): void
    {
        $languageFiles = glob(dirname(__DIR__, 2).'/src/lang/yarm_*.json');
        $this->assertNotEmpty($languageFiles);

        foreach ($languageFiles as $languageFile) {
            $contents = file_get_contents($languageFile);
            $this->assertStringNotContainsString('Long term repository (Vienna University Library)', $contents);
            $this->assertStringNotContainsString('Analyze one of your files with Voyant Tools', $contents);
        }
    }
}
