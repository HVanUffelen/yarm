<?php

namespace Yarm\Yarm\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Services\ReferenceDataResolver;
use Yarm\Yarm\Services\ReferenceDataCacheKey;
use Yarm\Yarm\Support\Locale;

class SetUserLanguage
{
    public function __construct(private readonly ReferenceDataResolver $referenceData)
    {
    }

    /**
     * Handle an incoming request.
     *
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $currentUserId = Auth::id();
        $sessionOwnerId = Session::get('userLanguage_user_id');

        if ($sessionOwnerId !== $currentUserId) {
            Session::forget(['userLanguage', 'userLanguage_user_id']);
        }

        $lang = (string) Session::get('userLanguage', 'eng');

        if ($currentUserId !== null) {
            $user = Auth::user();
            $languageId = $this->referenceData->languageId(
                ($user->options->language ?? null) ?? config('yarm.default_language', 'eng')
            );

            $languageCacheKey = ReferenceDataCacheKey::for('languages_all');
            if (Cache::has($languageCacheKey)) {
                $cached = Cache::get($languageCacheKey);
                $lang = $cached?->where('id', $languageId)->first()->code ?? 'eng';
            } else {
                $lang = Language::query()->where('id', $languageId)->value('code') ?? 'eng';
            }
        }

        $lang = (string) $lang;
        App::setLocale($this->resolveUiLocale($lang));

        if (Session::get('userLanguage') !== $lang || Session::get('userLanguage_user_id') !== $currentUserId) {
            Session::put('userLanguage', $lang);
            Session::put('userLanguage_user_id', $currentUserId);
        }

        return $next($request);
    }

    private function resolveUiLocale(string $lang): string
    {
        return Locale::uiLocaleFromBibliographicCode($lang);
    }
}
