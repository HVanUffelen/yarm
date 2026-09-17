<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Yarm\Yarm\Services\ReferenceDataCache;

class Statuse extends Model
{
    protected $fillable = ['name', 'enabled'];

    protected static function booted()
    {
        static::saved(function () {
            ReferenceDataCache::clearStatuses();
        });

        static::deleted(function () {
            ReferenceDataCache::clearStatuses();
        });
    }

    public function ref()
    {
        return $this->hasMany('App\Ref');
    }

    public static function listStatuses4Selectbox()
    {
        $list = self::pluck('name');
        foreach ($list as $status) {
            $statuses[strtolower($status)] = trans($status, [], app()->getLocale());
        }
        asort($statuses);
        return $statuses;
    }
}
