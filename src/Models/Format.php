<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Yarm\Yarm\Services\ReferenceDataCache;

class Format extends Model
{
    protected $fillable = ['name', 'enabled', 'order'];

    protected static function booted()
    {
        static::saved(function () {
            ReferenceDataCache::clearFormats();
        });

        static::deleted(function () {
            ReferenceDataCache::clearFormats();
        });
    }


    public static function listFormats4Selectbox()
    {
        return ReferenceDataCache::formats()
            ->pluck('name')
            ->mapWithKeys(fn($name) => [strtolower($name) => $name])
            ->sort()
            ->toArray();
    }

    public static function setFormatPreference (){
        $exportStyle = Auth()->user()->options?->export_style ?? 0;
        if (isset($exportStyle) && $exportStyle !== 0) {
            $preference = strtolower(
                ReferenceDataCache::formats()
                    ->where('id', $exportStyle)
                    ->pluck('name')
                    ->first()
            );
        }
        else
            $preference = 'pdf';

        return $preference;
    }

}
