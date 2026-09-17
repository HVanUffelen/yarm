<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Yarm\Yarm\Services\ReferenceDataCache;

class Genre extends Model
{
    protected $fillable = ['name', 'enabled', 'dwcode'];

    protected static function booted()
    {
        static::saved(function () {
            ReferenceDataCache::clearGenres();
        });

        static::deleted(function () {
            ReferenceDataCache::clearGenres();
        });
    }

    public static function listGenres4Selectbox()
    {
        $list = self::pluck('name');
        foreach ($list as $genre) {
            $genres[strtolower($genre)] = trans($genre, [], app()->getLocale());
        }
        asort($genres);
        return $genres;
    }

}
