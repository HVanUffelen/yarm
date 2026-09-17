<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Yarm\Yarm\Services\ReferenceDataCache;

class Identifier_type extends Model
{
    protected $fillable = ['name', 'enabled'];

    protected static function booted()
    {
        static::saved(function () {
            ReferenceDataCache::clearIdentifierTypes();
        });

        static::deleted(function () {
            ReferenceDataCache::clearIdentifierTypes();
        });
    }
}
