<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Yarm\Yarm\Services\ReferenceDataCache;

class License extends Model
{
    protected static function booted()
    {
        static::saved(function () {
            ReferenceDataCache::clearLicenses();
        });

        static::deleted(function () {
            ReferenceDataCache::clearLicenses();
        });
    }
}
