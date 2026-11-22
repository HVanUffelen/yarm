<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Yarm\Yarm\Models\Format;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Group_user;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Style;
use Yarm\Yarm\Services\ReferenceDataCache;
use Yarm\Yarm\Services\ReferenceDataResolver;

class OptionController extends Controller
{
    private const UI_LOCALE_MAP = [
        'eng' => 'en',
        'dut' => 'nl',
        'ger' => 'de',
        'pol' => 'pl',
        'cz' => 'cs',
        'hun' => 'hu',
        'se' => 'sv',
        'ita' => 'it',
        'sk' => 'sk',
        'rz' => 'sr_Latn',
        'fre' => 'fr',
        'ron' => 'ro',
        'rum' => 'ro',
        'sp' => 'es',
    ];

    /**
     * OptionController constructor.
     *
     * Applies the "auth" middleware to all controller actions.
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**

     * @return array<string,mixed>
     */
    public static function loadOptions(): array
    {
        // Because this controller has auth middleware, this should be true;
        // keeping it defensive in case you call it elsewhere.
        if (!Auth::check()) {
            [$enabledGroups, $enabledFormats, $enabledStyles] = self::loadFromCache();
            return self::loadOptionsForEmptyUser(self::loadUiLanguages(), $enabledGroups, $enabledFormats, $enabledStyles);
        }

        [$enabledGroups, $enabledFormats, $enabledStyles] = self::loadFromCache();
        $uiLanguages = self::loadUiLanguages();

        $user = Auth::user();
        $userId = (int) $user->id;

        // Prefer relationship property access; assumes User::options relation exists.
        $options = $user->options;

        if (!$options) {
            return self::loadOptionsForEmptyUser($uiLanguages, $enabledGroups, $enabledFormats, $enabledStyles);
        }

        $resolver = app(ReferenceDataResolver::class);
        $languageId = $resolver->languageId($options->language)
            ?? $resolver->languageId(config('yarm.default_language', 'eng'));
        $exportStyleId = $resolver->formatId($options->export_style)
            ?? $resolver->formatId(config('yarm.default_export_format', 'PDF'));
        $viewStyleId = $resolver->styleId($options->view_style)
            ?? $resolver->styleId(config('yarm.default_view_style', 'YARM'));

        // Resolve display names from loaded collections (no extra queries)
        $selectedLanguage = $uiLanguages->firstWhere('id', $languageId) ?? $uiLanguages->firstWhere('code', 'eng');
        $selectedLanguageName = $selectedLanguage?->name ?? 'English';
        $selectedLanguageId = (int) ($selectedLanguage?->id ?? $languageId);
        $selectedExportStyleName = $enabledFormats->firstWhere('id', $exportStyleId)?->name;
        $selectedViewStyleName = $enabledStyles->firstWhere('id', $viewStyleId)?->name;

        $data = [
            // User
            'userRole' => $user->roles->value('role'), // avoids loading full roles collection
            'userId'   => $userId,

            // Language
            'language'    => $selectedLanguageName,
            'language_id' => $selectedLanguageId,
            'languages'   => $uiLanguages->pluck('name', 'id'),

            // Groups
            'groups'         => $enabledGroups->pluck('name', 'id'),
            'user_group'     => Group_user::listPreselectedGroup($userId),
            'user_group_id'  => Auth()->User()?->preselectedGroup()?->id,
            'user_groups'    => Group::listGroups4user(),

            // Export styles
            'export_style'    => $selectedExportStyleName ? strtoupper($selectedExportStyleName) : null,
            'export_style_id' => $exportStyleId,
            'export_styles'   => $enabledFormats->pluck('name', 'id'),

            // View styles
            'view_style'    => $selectedViewStyleName ? strtoupper($selectedViewStyleName) : null,
            'view_style_id' => $viewStyleId,
            'view_styles'   => $enabledStyles->pluck('name', 'id'),
        ];

        // Add mapped option fields in the same {value,name} shape as before
        foreach (self::optionFieldMap() as $key => $column) {
            $data[$key] = [
                'value' => $options->{$column} ?? null,
                'name'  => $column,
            ];
        }

        return $data;
    }

    /**
     * Default data used when no user/options are available.
     *
     * @param  \Illuminate\Support\Collection  $enabledLanguages
     * @param  \Illuminate\Support\Collection  $enabledGroups
     * @param  \Illuminate\Support\Collection  $enabledFormats
     * @param  \Illuminate\Support\Collection  $enabledStyles
     * @return array<string,mixed>
     */
    private static function loadOptionsForEmptyUser(
        Collection $enabledLanguages,
        Collection $enabledGroups,
        Collection $enabledFormats,
        Collection $enabledStyles
    ): array {
        $resolver = app(ReferenceDataResolver::class);
        $languageId = $resolver->languageId(config('yarm.default_language', 'eng'));
        $formatId = $resolver->formatId(config('yarm.default_export_format', 'PDF'));
        $styleId = $resolver->styleId(config('yarm.default_view_style', 'YARM'));
        $languageName = $enabledLanguages->firstWhere('id', $languageId)?->name ?? 'English';
        $formatName = $enabledFormats->firstWhere('id', $formatId)?->name;
        $styleName = $enabledStyles->firstWhere('id', $styleId)?->name;

        return [
            'userRole' => 'Guest',
            'userId'   => 0,

            // Language
            'language'    => $languageName,
            'language_id' => $languageId,
            'languages'   => $enabledLanguages->pluck('name', 'id'),

            // Groups
            'groups'         => $enabledGroups->pluck('name', 'id'),
            'user_groups'    => [],
            'user_group'     => Group_user::listPreselectedGroup(0),
            'user_group_id'  => null,

            // Export styles
            'export_style'    => $formatName ? strtoupper($formatName) : null,
            'export_style_id' => $formatId,
            'export_styles'   => $enabledFormats->pluck('name', 'id'),

            // View styles
            'view_style'    => $styleName ? strtoupper($styleName) : null,
            'view_style_id' => $styleId,
            'view_styles'   => $enabledStyles->pluck('name', 'id'),

            // Options (same {value,name} shape)
            'sortorder' => [
                'name'  => 'sortorder',
                'value' => 'author,title,container,year,edition',
            ],
            'max_elastic' => [
                'name'  => 'max_elastic',
                'value' => 50,
            ],
            'recordPerPage' => [
                'name'  => 'records_per_page',
                'value' => 5,
            ],
            'showAutoCompletion' => [
                'name'  => 'show_auto_completion',
                'value' => 'true',
            ],
            'showBookshelf' => [
                'name'  => 'show_bookshelf',
                'value' => 'true',
            ],
            'checkFiles' => [
                'name'  => 'check_files',
                'value' => 'false',
            ],
            'show_modal_names' => [
                'name'  => 'show_modal_names',
                'value' => 'false',
            ],
            'show_dups' => [
                'name'  => 'show_dups',
                'value' => '0',
            ],
        ];
    }

    /**
     * Map of output keys (used in $data) to Option model column names.
     *
     * @return array<string,string>
     */
    private static function optionFieldMap(): array
    {
        return [
            'sortorder'          => 'sortorder',
            'max_elastic'        => 'max_elastic',
            'recordPerPage'      => 'records_per_page',
            'showAutoCompletion' => 'show_auto_completion',
            'private'            => 'Private', // consider renaming DB column to `private`
            'showBookshelf'      => 'show_bookshelf',
            'checkFiles'         => 'check_files',
            'show_modal_names'   => 'show_modal_names',
            'show_dups'          => 'show_dups',
        ];
    }

    /**
     * Load enabled lookup data, preferably from cache.
     *
     * Cache keys expected:
     * - languages_all:    Collection<Language>
     * - groups_enabled:   Collection<Group>
     * - formats_enabled:  Collection<Format>
     * - styles_enabled:   Collection<Style>
     *
     * @return array{0:Collection,1:Collection,2:Collection,3:Collection}
     */
    private static function loadFromCache(): array
    {
        $enabledGroups = ReferenceDataCache::groups();
        $enabledFormats = ReferenceDataCache::formats();
        $enabledStyles = ReferenceDataCache::styles();

        return [$enabledGroups, $enabledFormats, $enabledStyles];
    }

    /**
     * Load enabled UI languages and keep only locales that actually exist as translation files.
     */
    private static function loadUiLanguages(): Collection
    {
        $langPath = lang_path();
        $availableUiCodes = collect(glob($langPath . '/*.json') ?: [])
            ->map(static function (string $file): ?string {
                $filename = pathinfo($file, PATHINFO_FILENAME);

                return str_starts_with($filename, 'yarm_')
                    ? substr($filename, 5)
                    : null;
            })
            ->filter()
            ->values();

        $enabledLanguages = Language::query()
            ->select('id', 'name', 'code')
            ->where('enabled', 'true')
            ->orderBy('name')
            ->get();

        $uiLanguages = $enabledLanguages
            ->filter(static fn ($language) => $availableUiCodes->contains(self::mapUiLocaleCode((string) $language->code)))
            ->values();

        return $uiLanguages->isNotEmpty() ? $uiLanguages : $enabledLanguages;
    }

    private static function mapUiLocaleCode(string $code): string
    {
        return self::UI_LOCALE_MAP[$code] ?? $code;
    }
}
