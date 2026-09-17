<?php

namespace Yarm\Yarm\Models;

use Yarm\Yarm\Models\Ref;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Yarm\Yarm\Services\ReferenceDataCache;

class Style extends Model


{
    protected $fillable = ['name', 'enabled', 'order'];

    protected static function booted()
    {
        static::saved(function () {
            ReferenceDataCache::clearStyles();
        });

        static::deleted(function () {
            ReferenceDataCache::clearStyles();
        });
    }


    public static function listStyles4Selectbox()
    {
        $list = ReferenceDataCache::styles()->pluck('name');
        foreach ($list as $style) {
            if ($style == 'YARM')
                $styles[strtolower($style)] = 'Standard';
            else
                $styles[strtolower($style)] = $style;
        }
        asort($styles);
        return $styles;
    }

    public static function setStylePreference()
    {
        if (Auth()->user()) {
            $style = Auth()->user()->options?->view_style ?? 0;
            if (isset($style) && $style !== 0)
                $preference = strtolower(
                    ReferenceDataCache::styles()
                        ->firstWhere('id', $style)
                        ?->name
                );
            else
                $preference = strtolower(config('yarm.standard_citation_format', 'YARM'));
        } else
            $preference = strtolower(config('yarm.standard_citation_format', 'YARM'));

        return $preference;
    }

    public static function getNameStyle()
    {
        if (isset(Auth()->user()->id)) {
            $styleId = Auth()->user()->options?->view_style ?? 0;
            if (isset($styleId) && $styleId !== 0) {
                $name = ReferenceDataCache::styles()
                    ->firstWhere('id', $styleId)
                    ?->name;
                if (isset($name) && $name !== 0)
                    return strtolower($name);
                else
                    return config('yarm.standard_citation_format', 'yarm');
            } else
                return config('yarm.standard_citation_format', 'yarm');
        } else
            return config('yarm.standard_citation_format', 'yarm');

    }


}
