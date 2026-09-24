<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Yarm\Yarm\Services\ReferenceDataCache;

class Type extends Model
{

    protected $fillable = ['name','enabled'];

    protected static function booted()
    {
        static::saved(function () {
            ReferenceDataCache::clearTypes();
        });

        static::deleted(function () {
            ReferenceDataCache::clearTypes();
        });
    }

    public function ref()
    {
        return $this->hasMany(Ref::class);
    }
    public static function listTypes4Selectbox()
    {
        $list = self::where('enabled', 'true')->pluck('name');
        foreach ($list as $type) {
            $types[strtolower($type)] = trans($type, [], app()->getLocale());
        }
        asort($types);
        return $types;
    }
}
