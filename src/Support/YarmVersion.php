<?php

namespace Yarm\Yarm\Support;

use Composer\InstalledVersions;
use OutOfBoundsException;

final class YarmVersion
{
    public static function current(): string
    {
        try {
            $version = InstalledVersions::getPrettyVersion('yarm/yarm');
        } catch (OutOfBoundsException) {
            $version = null;
        }

        return $version ?: 'development';
    }

    public static function label(): string
    {
        $version = self::current();

        if (preg_match('/^\d/', $version) === 1) {
            $version = 'v'.$version;
        }

        return 'YARM '.$version;
    }
}
