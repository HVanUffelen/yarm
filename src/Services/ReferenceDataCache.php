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
        return Cache::rememberForever(self::ROLES_KEY, function () {
            return Role::select('id', 'name')
                ->where('enabled', 'true')
                ->get();
        });
    }

    public static function types()
    {
        return Cache::rememberForever(self::TYPES_KEY, function () {
            return Type::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function styles()
    {
        return Cache::rememberForever(self::STYLES_KEY, function () {
            return Style::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function formats()
    {
        return Cache::rememberForever(self::FORMATS_KEY, function () {
            return Format::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function groups()
    {
        return Cache::rememberForever(self::GROUPS_KEY, function () {
            return Group::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function languages()
    {
        return Cache::rememberForever(self::LANGUAGES_KEY, function () {
            return Language::select('id', 'name', 'code')
                ->orderBy('name')
                ->get();
        });
    }

    public static function genres()
    {
        return Cache::rememberForever(self::GENRES_KEY, function () {
            return Genre::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function statuses()
    {
        return Cache::rememberForever(self::STATUSES_KEY, function () {
            return Statuse::select('id', 'name')
                ->orderBy('name')
                ->get();
        });
    }

    public static function licenses()
    {
        return Cache::rememberForever(self::LICENSES_KEY, function () {
            return License::select('id', 'name')
                ->where('enabled', 'true')
                ->orderBy('name')
                ->get();
        });
    }

    public static function identifierTypes()
    {
        return Cache::rememberForever(self::IDENTIFIER_TYPES_KEY, function () {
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

    public static function clearAll(): void
    {
        ReferenceDataResolver::clear();
        Cache::forget(self::ROLES_KEY);
        Cache::forget(self::TYPES_KEY);
        Cache::forget(self::STYLES_KEY);
        Cache::forget(self::FORMATS_KEY);
        Cache::forget(self::GROUPS_KEY);
        Cache::forget(self::LANGUAGES_KEY);
        Cache::forget(self::GENRES_KEY);
        Cache::forget(self::STATUSES_KEY);
        Cache::forget(self::LICENSES_KEY);
        Cache::forget(self::IDENTIFIER_TYPES_KEY);
    }

    public static function clearRoles(): void
    {
        ReferenceDataResolver::clear('role');
        Cache::forget(self::ROLES_KEY);
    }

    public static function clearTypes(): void
    {
        ReferenceDataResolver::clear('type');
        Cache::forget(self::TYPES_KEY);
    }

    public static function clearStyles(): void
    {
        ReferenceDataResolver::clear('style');
        Cache::forget(self::STYLES_KEY);
    }

    public static function clearFormats(): void
    {
        ReferenceDataResolver::clear('format');
        Cache::forget(self::FORMATS_KEY);
    }

    public static function clearGroups(): void
    {
        Cache::forget(self::GROUPS_KEY);
    }

    public static function clearLanguages(): void
    {
        ReferenceDataResolver::clear('language');
        Cache::forget(self::LANGUAGES_KEY);
    }

    public static function clearGenres(): void
    {
        ReferenceDataResolver::clear('genre');
        Cache::forget(self::GENRES_KEY);
    }

    public static function clearStatuses(): void
    {
        ReferenceDataResolver::clear('status');
        Cache::forget(self::STATUSES_KEY);
    }

    public static function clearLicenses(): void
    {
        ReferenceDataResolver::clear('license');
        Cache::forget(self::LICENSES_KEY);
    }

    public static function clearIdentifierTypes(): void
    {
        ReferenceDataResolver::clear('identifier_type');
        Cache::forget(self::IDENTIFIER_TYPES_KEY);
    }
}
