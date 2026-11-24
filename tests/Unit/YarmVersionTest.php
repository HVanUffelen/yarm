<?php

namespace Yarm\Yarm\Tests\Unit;

use Composer\InstalledVersions;
use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Support\YarmVersion;

class YarmVersionTest extends TestCase
{
    public function test_it_reports_the_installed_core_package_version(): void
    {
        $installedVersion = InstalledVersions::getPrettyVersion('yarm/yarm');

        $this->assertNotNull($installedVersion);
        $this->assertSame($installedVersion, YarmVersion::current());

        $displayVersion = preg_match('/^\d/', $installedVersion) === 1
            ? 'v'.$installedVersion
            : $installedVersion;

        $this->assertSame('YARM '.$displayVersion, YarmVersion::label());
    }
}
