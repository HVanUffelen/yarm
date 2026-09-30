<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Yarm\Yarm\Services\ReferenceDataCache;

class Language extends Model
{

    protected $fillable = ['name', 'code','enabled'];

    protected static function booted()
    {
        static::saved(function () {
            ReferenceDataCache::clearLanguages();
        });

        static::deleted(function () {
            ReferenceDataCache::clearLanguages();
        });
    }

    public function refs()
    {
        return $this->hasMany('App\Ref');
    }

    public static function listLanguages4Selectbox()
    {
        $list = self::select('name', 'code')->get();
        $displayLocale = app()->getLocale();
        $codeCounts = $list
            ->filter(fn ($language) => trim((string) $language->code) !== '')
            ->countBy(fn ($language) => strtolower(trim((string) $language->code)));

        foreach ($list as $language) {
            $translated = null;
            $code = strtolower(trim((string) $language->code));

            if (class_exists(\Locale::class)
                && $code !== ''
                && ($codeCounts[$code] ?? 0) === 1) {
                $translated = \Locale::getDisplayLanguage((string) $language->code, $displayLocale);
            }

            if (!is_string($translated)
                || trim($translated) === ''
                || strtolower(trim($translated)) === $code) {
                $translated = trans($language->name, [], app()->getLocale());
            }

            $languages[strtolower($language->name)] = $translated;
        }
        asort($languages);
        return $languages;
    }
}
