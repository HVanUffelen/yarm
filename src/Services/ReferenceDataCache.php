<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Format;
use Yarm\Yarm\Models\Genre;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Identifier_type;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\License;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Models\Style;
use Yarm\Yarm\Models\Statuse;
use Yarm\Yarm\Models\Type;
use Illuminate\Support\Facades\Cache;

class ReferenceDataCache
{
    public const ROLES_KEY = 'roles_enabled';
    public const TYPES_KEY = 'types_enabled';
    public const STYLES_KEY = 'styles_enabled';
    public const FORMATS_KEY = 'formats_enabled';
    public const GROUPS_KEY = 'groups_enabled';
    public const LANGUAGES_KEY = 'languages_all';
    public const GENRES_KEY = 'genres_enabled';
    public const STATUSES_KEY = 'statuses_all';
    public const LICENSES_KEY = 'licenses_enabled';
    public const IDENTIFIER_TYPES_KEY = 'identifier_types_all';

    public static function roles()
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for(self::ROLES_KEY), function () {
            return Role::select('id', 'name')
                ->where('enabled', 'true')
                ->get();
        });
    }

    public static function types()
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for(self::TYPES_KEY), function () {
            return Type::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function styles()
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for(self::STYLES_KEY), function () {
            return Style::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function formats()
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for(self::FORMATS_KEY), function () {
            return Format::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function groups()
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for(self::GROUPS_KEY), function () {
            return Group::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function languages()
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for(self::LANGUAGES_KEY), function () {
            return Language::select('id', 'name', 'code')
                ->orderBy('name')
                ->get();
        });
    }

    public static function genres()
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for(self::GENRES_KEY), function () {
            return Genre::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function statuses()
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for(self::STATUSES_KEY), function () {
            return Statuse::select('id', 'name')
                ->orderBy('name')
                ->get();
        });
    }

    public static function licenses()
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for(self::LICENSES_KEY), function () {
            return License::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function identifierTypes()
    {
        return Cache::rememberForever(ReferenceDataCacheKey::for(self::IDENTIFIER_TYPES_KEY), function () {
            return Identifier_type::select('id', 'name')
                ->orderBy('name')
                ->get();
        });
    }

    public static function all(): array
    {
        return [
            'roles' => self::roles(),
            'types' => self::types(),
            'styles' => self::styles(),
            'formats' => self::formats(),
            'groups' => self::groups(),
            'languages' => self::languages(),
            'genres' => self::genres(),
            'statuses' => self::statuses(),
            'licenses' => self::licenses(),
            'identifierTypes' => self::identifierTypes(),
        ];
    }

    private static function forget(string $key): void
    {
        Cache::forget($key); // Retire legacy unscoped entries as well.
        Cache::forget(ReferenceDataCacheKey::for($key));
    }

    public static function clearAll(): void
    {
        ReferenceDataResolver::clear();
        self::forget(self::ROLES_KEY);
        self::forget(self::TYPES_KEY);
        self::forget(self::STYLES_KEY);
        self::forget(self::FORMATS_KEY);
        self::forget(self::GROUPS_KEY);
        self::forget(self::LANGUAGES_KEY);
        self::forget(self::GENRES_KEY);
        self::forget(self::STATUSES_KEY);
        self::forget(self::LICENSES_KEY);
        self::forget(self::IDENTIFIER_TYPES_KEY);
    }

    public static function clearRoles(): void
    {
        ReferenceDataResolver::clear('role');
        self::forget(self::ROLES_KEY);
    }

    public static function clearTypes(): void
    {
        ReferenceDataResolver::clear('type');
        self::forget(self::TYPES_KEY);
    }

    public static function clearStyles(): void
    {
        ReferenceDataResolver::clear('style');
        self::forget(self::STYLES_KEY);
    }

    public static function clearFormats(): void
    {
        ReferenceDataResolver::clear('format');
        self::forget(self::FORMATS_KEY);
    }

    public static function clearGroups(): void
    {
        self::forget(self::GROUPS_KEY);
    }

    public static function clearLanguages(): void
    {
        ReferenceDataResolver::clear('language');
        self::forget(self::LANGUAGES_KEY);
    }

    public static function clearGenres(): void
    {
        ReferenceDataResolver::clear('genre');
        self::forget(self::GENRES_KEY);
    }

    public static function clearStatuses(): void
    {
        ReferenceDataResolver::clear('status');
        self::forget(self::STATUSES_KEY);
    }

    public static function clearLicenses(): void
    {
        ReferenceDataResolver::clear('license');
        self::forget(self::LICENSES_KEY);
    }

    public static function clearIdentifierTypes(): void
    {
        ReferenceDataResolver::clear('identifier_type');
        self::forget(self::IDENTIFIER_TYPES_KEY);
    }
}
