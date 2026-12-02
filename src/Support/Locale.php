<?php

namespace Yarm\Yarm\Support;

final class Locale
{
    private const CONTROLLED_LANGUAGES = [
        'ara' => [
            'name' => 'Arabic',
            'iso_639_1' => 'ar',
            'iso_639_2' => 'ara',
            'kind' => 'language',
            'aliases' => [
                'arabic',
                'arabisch',
                'arab',
                'ara',
                'ar',
                'arab.',
                'arabische',
                'arabischen',
            ],
        ],
        'deu' => [
            'name' => 'German',
            'iso_639_1' => 'de',
            'iso_639_2' => 'ger',
            'kind' => 'language',
            'aliases' => [
                'german',
                'deutsch',
                'deutschen',
                'althochdeutschen',
                'allemand',
                'allemande',
                'allemands',
                'allemandes',
                'duits',
                'dt',
                'dt.',
                'ger',
                'deu',
                'de',
            ],
        ],
        'dut' => [
            'name' => 'Dutch',
            'iso_639_1' => 'nl',
            'iso_639_2' => 'dut',
            'kind' => 'language',
            'aliases' => [
                'dutch',
                'niederl',
                'niederl.',
                'niederländ',
                'niederländ.',
                'niederländisch',
                'niederländischen',
                'holl',
                'holl.',
                'holländisch',
                'holländischen',
                'flam',
                'flämischen',
                'néerlandais',
                'neerlandais',
                'nederlands',
                'dut',
                'nld',
                'nl',
            ],
        ],
        'fre' => [
            'name' => 'French',
            'iso_639_1' => 'fr',
            'iso_639_2' => 'fre',
            'kind' => 'language',
            'aliases' => [
                'french',
                'franz',
                'franz.',
                'französisch',
                'französischen',
                'français',
                'francais',
                'frans',
                'fre',
                'fra',
                'fr',
            ],
        ],
        'grc' => [
            'name' => 'Greek (ancient)',
            'iso_639_1' => null,
            'iso_639_2' => 'grc',
            'kind' => 'historical_language',
            'aliases' => [
                'greek (ancient)',
                'ancient greek',
                'altgriech',
                'altgriech.',
                'altgriechisch',
                'grc',
            ],
        ],
        'spa' => [
            'name' => 'Spanish',
            'iso_639_1' => 'es',
            'iso_639_2' => 'spa',
            'kind' => 'language',
            'aliases' => [
                'spanish',
                'spanisch',
                'spanischen',
                'span',
                'span.',
                'spa',
                'es',
            ],
        ],
        'afr' => [
            'name' => 'Afrikaans',
            'iso_639_1' => 'af',
            'iso_639_2' => 'afr',
            'kind' => 'language',
            'aliases' => ['afrikaans', 'afrik', 'afrik.', 'afrikanischen', 'afr', 'af'],
        ],
        'alb' => [
            'name' => 'Albanian',
            'iso_639_1' => 'sq',
            'iso_639_2' => 'alb',
            'kind' => 'language',
            'aliases' => ['albanian', 'albanisch', 'albanischen', 'alb', 'sq'],
        ],
        'arm' => [
            'name' => 'Armenian',
            'iso_639_1' => 'hy',
            'iso_639_2' => 'arm',
            'kind' => 'language',
            'aliases' => ['armenian', 'armenisch', 'armenischen', 'arm', 'hy'],
        ],
        'asm' => [
            'name' => 'Assamese',
            'iso_639_1' => 'as',
            'iso_639_2' => 'asm',
            'kind' => 'language',
            'aliases' => ['assamese', 'assam', 'assam.', 'assamsischen', 'asm', 'as'],
        ],
        'aze' => [
            'name' => 'Azerbaijani',
            'iso_639_1' => 'az',
            'iso_639_2' => 'aze',
            'kind' => 'language',
            'aliases' => ['azerbaijani', 'azeri', 'azerisch', 'azerischen', 'aze', 'az'],
        ],
        'baq' => [
            'name' => 'Basque',
            'iso_639_1' => 'eu',
            'iso_639_2' => 'baq',
            'kind' => 'language',
            'aliases' => ['basque', 'baskisch', 'baskischen', 'bask', 'bask.', 'baq', 'eu'],
        ],
        'bre' => [
            'name' => 'Breton',
            'iso_639_1' => 'br',
            'iso_639_2' => 'bre',
            'kind' => 'language',
            'aliases' => ['breton', 'bretonisch', 'bre', 'br'],
        ],
        'bul' => [
            'name' => 'Bulgarian',
            'iso_639_1' => 'bg',
            'iso_639_2' => 'bul',
            'kind' => 'language',
            'aliases' => ['bulgarian', 'bulgarisch', 'bulgarischen', 'bulg', 'bulg.', 'bul', 'bg'],
        ],
        'cat' => [
            'name' => 'Catalan',
            'iso_639_1' => 'ca',
            'iso_639_2' => 'cat',
            'kind' => 'language',
            'aliases' => ['catalan', 'catalanisch', 'catalanischen', 'catal', 'catal.', 'cat', 'ca'],
        ],
        'chi' => [
            'name' => 'Chinese',
            'iso_639_1' => 'zh',
            'iso_639_2' => 'chi',
            'kind' => 'language',
            'aliases' => ['chinese', 'chinesisch', 'chinesischen', 'chin', 'chin.', 'chi', 'zho', 'zh'],
        ],
        'hrv' => [
            'name' => 'Croatian',
            'iso_639_1' => 'hr',
            'iso_639_2' => 'hrv',
            'kind' => 'language',
            'aliases' => ['croatian', 'kroatisch', 'kroatischen', 'croatischen', 'kroat', 'kroat.', 'hrv', 'hr'],
        ],
        'cze' => [
            'name' => 'Czech',
            'iso_639_1' => 'cs',
            'iso_639_2' => 'cze',
            'kind' => 'language',
            'aliases' => ['czech', 'tschechisch', 'tschechischen', 'tschech', 'tschech.', 'cze', 'ces', 'cs'],
        ],
        'dan' => [
            'name' => 'Danish',
            'iso_639_1' => 'da',
            'iso_639_2' => 'dan',
            'kind' => 'language',
            'aliases' => ['danish', 'daenisch', 'daenischen', 'dänischen', 'dän', 'dan', 'da'],
        ],
        'eng' => [
            'name' => 'English',
            'iso_639_1' => 'en',
            'iso_639_2' => 'eng',
            'kind' => 'language',
            'aliases' => ['english', 'englisch', 'englischen', 'engl', 'engl.', 'anglais', 'engels', 'eng', 'en'],
        ],
        'est' => [
            'name' => 'Estonian',
            'iso_639_1' => 'et',
            'iso_639_2' => 'est',
            'kind' => 'language',
            'aliases' => ['estonian', 'estnisch', 'esthnischen', 'est', 'est.', 'et'],
        ],
        'fin' => [
            'name' => 'Finnish',
            'iso_639_1' => 'fi',
            'iso_639_2' => 'fin',
            'kind' => 'language',
            'aliases' => ['finnish', 'finnisch', 'finnischen', 'finn', 'fin', 'fi'],
        ],
        'fry' => [
            'name' => 'Frisian',
            'iso_639_1' => 'fy',
            'iso_639_2' => 'fry',
            'kind' => 'language',
            'aliases' => ['frisian', 'fries', 'friesisch', 'frisischen', 'fris', 'fris.', 'fry', 'fy'],
        ],
        'geo' => [
            'name' => 'Georgian',
            'iso_639_1' => 'ka',
            'iso_639_2' => 'geo',
            'kind' => 'language',
            'aliases' => ['georgian', 'georgisch', 'georgischen', 'geo', 'geo.', 'kat', 'ka'],
        ],
        'gre' => [
            'name' => 'Greek',
            'iso_639_1' => 'el',
            'iso_639_2' => 'gre',
            'kind' => 'language',
            'aliases' => ['greek', 'modern greek', 'griechisch', 'griechischen', 'griech', 'grie', 'grie.', 'gr', 'gre', 'ell', 'el'],
        ],
        'heb' => [
            'name' => 'Hebrew',
            'iso_639_1' => 'he',
            'iso_639_2' => 'heb',
            'kind' => 'language',
            'aliases' => ['hebrew', 'hebraeisch', 'hebraeischen', 'hebräisch', 'hebräischen', 'hebr', 'hebr.', 'heb', 'he'],
        ],
        'gle' => [
            'name' => 'Irish',
            'iso_639_1' => 'ga',
            'iso_639_2' => 'gle',
            'kind' => 'language',
            'aliases' => ['irish', 'irisch', 'irischen', 'gle', 'ga'],
        ],
        'ice' => [
            'name' => 'Icelandic',
            'iso_639_1' => 'is',
            'iso_639_2' => 'ice',
            'kind' => 'language',
            'aliases' => ['icelandic', 'islaendisch', 'isländisch', 'isländ', 'isl', 'isl.', 'ice', 'isl', 'is'],
        ],
        'ita' => [
            'name' => 'Italian',
            'iso_639_1' => 'it',
            'iso_639_2' => 'ita',
            'kind' => 'language',
            'aliases' => ['italian', 'italienisch', 'italienischen', 'ital', 'ital.', 'ita', 'it'],
        ],
        'jpn' => [
            'name' => 'Japanese',
            'iso_639_1' => 'ja',
            'iso_639_2' => 'jpn',
            'kind' => 'language',
            'aliases' => ['japanese', 'japanisch', 'japanischen', 'jap', 'jap.', 'jpn', 'ja'],
        ],
        'kor' => [
            'name' => 'Korean',
            'iso_639_1' => 'ko',
            'iso_639_2' => 'kor',
            'kind' => 'language',
            'aliases' => ['korean', 'koreanisch', 'koreanischen', 'kor', 'ko'],
        ],
        'kur' => [
            'name' => 'Kurdish',
            'iso_639_1' => 'ku',
            'iso_639_2' => 'kur',
            'kind' => 'language',
            'aliases' => ['kurdish', 'kurdisch', 'kurdischen', 'kurd', 'kurd.', 'kur', 'ku'],
        ],
        'lat' => [
            'name' => 'Latin',
            'iso_639_1' => 'la',
            'iso_639_2' => 'lat',
            'kind' => 'historical_language',
            'aliases' => ['latin', 'latein', 'lateinisch', 'lateinischen', 'lat', 'lat.', 'la'],
        ],
        'lit' => [
            'name' => 'Lithuanian',
            'iso_639_1' => 'lt',
            'iso_639_2' => 'lit',
            'kind' => 'language',
            'aliases' => ['lithuanian', 'litauisch', 'lit', 'lt'],
        ],
        'mac' => [
            'name' => 'Macedonian',
            'iso_639_1' => 'mk',
            'iso_639_2' => 'mac',
            'kind' => 'language',
            'aliases' => ['macedonian', 'mazedonisch', 'mazedonischen', 'mazed', 'mazed.', 'mac', 'mkd', 'mk'],
        ],
        'nor' => [
            'name' => 'Norwegian',
            'iso_639_1' => 'no',
            'iso_639_2' => 'nor',
            'kind' => 'language',
            'aliases' => ['norwegian', 'norwegisch', 'norwegischen', 'norw', 'norweg', 'norweg.', 'nor', 'no'],
        ],
        'per' => [
            'name' => 'Persian',
            'iso_639_1' => 'fa',
            'iso_639_2' => 'per',
            'kind' => 'language',
            'aliases' => ['persian', 'persisch', 'persischen', 'pers', 'pers.', 'per', 'fas', 'fa'],
        ],
        'orm' => [
            'name' => 'Oromo',
            'iso_639_1' => 'om',
            'iso_639_2' => 'orm',
            'kind' => 'language',
            'aliases' => ['oromo', 'orm', 'om'],
        ],
        'pol' => [
            'name' => 'Polish',
            'iso_639_1' => 'pl',
            'iso_639_2' => 'pol',
            'kind' => 'language',
            'aliases' => ['polish', 'polnisch', 'polnischen', 'poln', 'poln.', 'pol', 'pl'],
        ],
        'por' => [
            'name' => 'Portuguese',
            'iso_639_1' => 'pt',
            'iso_639_2' => 'por',
            'kind' => 'language',
            'aliases' => ['portuguese', 'portugiesisch', 'portugiesischen', 'port', 'port.', 'portug', 'por', 'pt'],
        ],
        'rum' => [
            'name' => 'Romanian',
            'iso_639_1' => 'ro',
            'iso_639_2' => 'rum',
            'kind' => 'language',
            'aliases' => ['romanian', 'rumaenisch', 'rumänisch', 'romanisch', 'romaenischen', 'romänischen', 'rumän', 'rom', 'rom.', 'rum', 'ron', 'ro'],
        ],
        'rus' => [
            'name' => 'Russian',
            'iso_639_1' => 'ru',
            'iso_639_2' => 'rus',
            'kind' => 'language',
            'aliases' => ['russian', 'russisch', 'russischen', 'russ', 'russ.', 'russe', 'russes', 'rus', 'ru'],
        ],
        'srp' => [
            'name' => 'Serbian',
            'iso_639_1' => 'sr',
            'iso_639_2' => 'srp',
            'kind' => 'language',
            'aliases' => ['serbian', 'serbisch', 'serbischen', 'serb', 'serb.', 'srp', 'sr'],
        ],
        'slo' => [
            'name' => 'Slovak',
            'iso_639_1' => 'sk',
            'iso_639_2' => 'slo',
            'kind' => 'language',
            'aliases' => ['slovak', 'slowakisch', 'slowakischen', 'slowak', 'slowak.', 'slo', 'slk', 'sk'],
        ],
        'slv' => [
            'name' => 'Slovenian',
            'iso_639_1' => 'sl',
            'iso_639_2' => 'slv',
            'kind' => 'language',
            'aliases' => ['slovenian', 'slowenisch', 'slowenischen', 'slowen', 'slowen.', 'slv', 'sl'],
        ],
        'swe' => [
            'name' => 'Swedish',
            'iso_639_1' => 'sv',
            'iso_639_2' => 'swe',
            'kind' => 'language',
            'aliases' => ['swedish', 'schwedisch', 'schwedischen', 'schwed', 'swed', 'swed.', 'swedischen', 'swe', 'sv'],
        ],
        'tur' => [
            'name' => 'Turkish',
            'iso_639_1' => 'tr',
            'iso_639_2' => 'tur',
            'kind' => 'language',
            'aliases' => ['turkish', 'tuerkisch', 'tuerkischen', 'türkisch', 'türkischen', 'türk', 'tuerk', 'tuerk.', 'tur', 'tr'],
        ],
        'ukr' => [
            'name' => 'Ukrainian',
            'iso_639_1' => 'uk',
            'iso_639_2' => 'ukr',
            'kind' => 'language',
            'aliases' => ['ukrainian', 'ukrainisch', 'ukrainischen', 'ukrain', 'ukra', 'ukra.', 'ukr', 'uk'],
        ],
        'hun' => [
            'name' => 'Hungarian',
            'iso_639_1' => 'hu',
            'iso_639_2' => 'hun',
            'kind' => 'language',
            'aliases' => ['hungarian', 'ungarisch', 'ungarischen', 'ung', 'ung.', 'ungar', 'hun', 'hu'],
        ],
        'vie' => [
            'name' => 'Vietnamese',
            'iso_639_1' => 'vi',
            'iso_639_2' => 'vie',
            'kind' => 'language',
            'aliases' => ['vietnamese', 'vietnamesisch', 'vietnamesischen', 'vietnam', 'vietnam.', 'vie', 'vi'],
        ],
        'wel' => [
            'name' => 'Welsh',
            'iso_639_1' => 'cy',
            'iso_639_2' => 'wel',
            'kind' => 'language',
            'aliases' => ['welsh', 'kymr', 'wel', 'cym', 'cy'],
        ],
        'chu' => [
            'name' => 'Old Church Slavonic',
            'iso_639_1' => 'cu',
            'iso_639_2' => 'chu',
            'kind' => 'historical_language',
            'aliases' => ['old church slavonic', 'old church slavic', 'altslaw', 'chu', 'cu'],
        ],
        'cop' => [
            'name' => 'Coptic',
            'iso_639_1' => null,
            'iso_639_2' => 'cop',
            'kind' => 'historical_language',
            'aliases' => ['coptic', 'kopt', 'cop'],
        ],
        'dum' => [
            'name' => 'Middle Dutch',
            'iso_639_1' => null,
            'iso_639_2' => 'dum',
            'kind' => 'historical_language',
            'aliases' => ['middle dutch', 'mittel niederländischen', 'moyen-néerlandais', 'moyen-neerlandais', 'dum'],
        ],
        'epo' => [
            'name' => 'Esperanto',
            'iso_639_1' => 'eo',
            'iso_639_2' => 'epo',
            'kind' => 'constructed_language',
            'aliases' => ['esperanto', 'epo', 'eo'],
        ],
        'got' => [
            'name' => 'Gothic',
            'iso_639_1' => null,
            'iso_639_2' => 'got',
            'kind' => 'historical_language',
            'aliases' => ['gothic', 'got'],
        ],
        'ibo' => [
            'name' => 'Igbo',
            'iso_639_1' => 'ig',
            'iso_639_2' => 'ibo',
            'kind' => 'language',
            'aliases' => ['igbo', 'ibo', 'ig'],
        ],
        'ind' => [
            'name' => 'Indonesian',
            'iso_639_1' => 'id',
            'iso_639_2' => 'ind',
            'kind' => 'language',
            'aliases' => ['indonesian', 'indonesisch', 'indones', 'ind', 'id'],
        ],
        'ota' => [
            'name' => 'Ottoman',
            'iso_639_1' => null,
            'iso_639_2' => 'ota',
            'kind' => 'historical_language',
            'aliases' => ['ottoman', 'ottoman turkish', 'osman.-türk', 'ota'],
        ],
        'san' => [
            'name' => 'Sanskrit',
            'iso_639_1' => 'sa',
            'iso_639_2' => 'san',
            'kind' => 'historical_language',
            'aliases' => ['sanskrit', 'san', 'sa'],
        ],
        'syr' => [
            'name' => 'Syriac',
            'iso_639_1' => null,
            'iso_639_2' => 'syr',
            'kind' => 'historical_language',
            'aliases' => ['syriac', 'syr'],
        ],
        'tam' => [
            'name' => 'Tamil',
            'iso_639_1' => 'ta',
            'iso_639_2' => 'tam',
            'kind' => 'language',
            'aliases' => ['tamil', 'tam', 'ta'],
        ],
        'tem' => [
            'name' => 'Temne',
            'iso_639_1' => null,
            'iso_639_2' => 'tem',
            'kind' => 'language',
            'aliases' => ['temne', 'tem'],
        ],
        'yid' => [
            'name' => 'Yiddish',
            'iso_639_1' => 'yi',
            'iso_639_2' => 'yid',
            'kind' => 'language',
            'aliases' => ['yiddish', 'jidd', 'yid', 'yi'],
        ],
    ];

    private const UI_LOCALE_MAP = [
        'eng' => 'en',
        'dut' => 'nl',
        'ger' => 'de',
        'deu' => 'de',
        'fra' => 'fr',
        'nld' => 'nl',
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

    private const LEGACY_AMBIGUOUS_SOURCE_LANGUAGE_FORMS = [
        'ind' => 'Indian',
        'indischen' => 'Indian',
        'mal' => 'Malay',
        'maleisischen' => 'Malay',
        'serbo-kroatischen' => 'Serbo-Croatian',
    ];

    private const LEGACY_AMBIGUOUS_CATALOGUING_MARKERS = [
        'nub' => 'Nubian languages',
        'serbokroat' => 'Serbo-Croatian',
        'sorb' => 'Sorbian languages',
        'äthiop' => 'Ethiopic',
    ];

    private const GERMAN_CATALOGUING_LANGUAGE_MARKERS = [];

    private const SOURCE_LANGUAGE_FORMS = [];

    public static function localeFromLanguageName(string $name): ?string
    {
        $resolved = self::resolveLanguage($name);
        if ($resolved !== null && is_string($resolved['iso_639_1'] ?? null)) {
            return $resolved['iso_639_1'];
        }

        return null;
    }

    public static function controlledLanguages(): array
    {
        return array_map(static function (array $language): array {
            return [
                'name' => (string) ($language['name'] ?? ''),
                'code' => (string) ($language['iso_639_2'] ?? ''),
                'iso_639_1' => $language['iso_639_1'] ?? null,
                'iso_639_2' => (string) ($language['iso_639_2'] ?? ''),
                'kind' => (string) ($language['kind'] ?? 'language'),
                'aliases' => array_values(array_filter(array_map(
                    static fn ($alias): string => (string) $alias,
                    (array) ($language['aliases'] ?? [])
                ))),
                'safe_to_auto_create' => trim((string) ($language['name'] ?? '')) !== ''
                    && trim((string) ($language['iso_639_2'] ?? '')) !== '',
            ];
        }, self::CONTROLLED_LANGUAGES);
    }

    public static function languageNameFromCode(string $code): ?string
    {
        $normalized = strtolower(trim($code));

        $resolved = self::resolveLanguage($normalized);
        if ($resolved !== null) {
            return $resolved['name'];
        }

        return null;
    }

    public static function resolveLanguage(string $value): ?array
    {
        $normalized = self::normalizeLanguageMarker($value);
        if ($normalized === '') {
            return null;
        }

        $normalized = rtrim($normalized, '.');

        foreach (self::CONTROLLED_LANGUAGES as $canonicalCode => $language) {
            $aliases = array_merge(
                [
                    (string) $language['name'],
                    (string) ($language['iso_639_1'] ?? ''),
                    (string) ($language['iso_639_2'] ?? ''),
                    $canonicalCode,
                ],
                (array) ($language['aliases'] ?? [])
            );

            foreach ($aliases as $alias) {
                if ($alias !== '' && $normalized === rtrim(self::normalizeLanguageMarker((string) $alias), '.')) {
                    return [
                        'name' => $language['name'],
                        'code' => $language['iso_639_2'],
                        'iso_639_1' => $language['iso_639_1'],
                        'iso_639_2' => $language['iso_639_2'],
                        'kind' => $language['kind'],
                        'matched_by' => 'controlled_registry',
                    ];
                }
            }
        }

        return null;
    }

    public static function languageNameFromMarker(string $marker, array $markerMap = []): ?string
    {
        $normalized = self::normalizeLanguageMarker($marker);
        if ($normalized === '') {
            return null;
        }

        $normalizedMap = [];
        foreach ($markerMap as $key => $value) {
            $normalizedMap[self::normalizeLanguageMarker((string) $key)] = (string) $value;
        }

        $lookupKeys = array_values(array_unique([
            $normalized,
            rtrim($normalized, '.'),
        ]));

        foreach ($lookupKeys as $lookupKey) {
            if (isset($normalizedMap[$lookupKey])) {
                return self::languageNameFromMarkerMapValue($normalizedMap[$lookupKey], true);
            }
        }

        foreach ($lookupKeys as $lookupKey) {
            $languageName = self::languageNameFromMarkerMapValue($lookupKey);
            if ($languageName !== null) {
                return $languageName;
            }
        }

        return null;
    }

    public static function sourceLanguageForms(): array
    {
        return self::controlledSourceLanguageForms()
            + self::LEGACY_AMBIGUOUS_SOURCE_LANGUAGE_FORMS
            + self::LEGACY_AMBIGUOUS_CATALOGUING_MARKERS;
    }

    public static function germanSourceLanguageForms(): array
    {
        return self::sourceLanguageForms();
    }

    public static function legacyLanguageFormAudit(): array
    {
        $sources = [
            'legacy_ambiguous_source_language_forms' => self::LEGACY_AMBIGUOUS_SOURCE_LANGUAGE_FORMS,
            'legacy_ambiguous_cataloguing_markers' => self::LEGACY_AMBIGUOUS_CATALOGUING_MARKERS,
        ];
        $audit = [
            'resolved' => [],
            'unresolved' => [],
            'mismatched' => [],
        ];

        foreach ($sources as $source => $forms) {
            foreach ($forms as $form => $expectedLanguage) {
                $resolved = self::resolveLanguage((string) $form);
                if ($resolved === null) {
                    $audit['unresolved'][] = [
                        'source' => $source,
                        'form' => (string) $form,
                        'expected_language' => (string) $expectedLanguage,
                    ];
                    continue;
                }

                $resolvedName = (string) ($resolved['name'] ?? '');
                if (self::normalizeLanguageMarker($resolvedName) !== self::normalizeLanguageMarker((string) $expectedLanguage)) {
                    $audit['mismatched'][] = [
                        'source' => $source,
                        'form' => (string) $form,
                        'expected_language' => (string) $expectedLanguage,
                        'resolved_language' => $resolvedName,
                    ];
                    continue;
                }

                $audit['resolved'][] = [
                    'source' => $source,
                    'form' => (string) $form,
                    'language' => $resolvedName,
                ];
            }
        }

        return $audit;
    }

    private static function languageNameFromMarkerMapValue(string $value, bool $allowConfiguredLanguageName = false): ?string
    {
        $normalized = self::normalizeLanguageMarker($value);
        if ($normalized === '') {
            return null;
        }

        $resolved = self::resolveLanguage($normalized);
        if ($resolved !== null) {
            return $resolved['name'];
        }

        $cataloguingLanguage = self::LEGACY_AMBIGUOUS_CATALOGUING_MARKERS[$normalized] ?? null;
        if (is_string($cataloguingLanguage) && $cataloguingLanguage !== '') {
            return $cataloguingLanguage;
        }

        $sourceLanguage = self::LEGACY_AMBIGUOUS_SOURCE_LANGUAGE_FORMS[$normalized] ?? null;
        if (is_string($sourceLanguage) && $sourceLanguage !== '') {
            return $sourceLanguage;
        }

        $uiLocale = self::UI_LOCALE_MAP[$normalized] ?? null;
        if (is_string($uiLocale) && str_contains($uiLocale, '_')) {
            $uiLocale = strtolower(strtok($uiLocale, '_') ?: '');
        }

        if (is_string($uiLocale) && $uiLocale !== '') {
            return self::languageNameFromCode($uiLocale);
        }

        if ($allowConfiguredLanguageName) {
            return trim($value);
        }

        return null;
    }

    private static function controlledSourceLanguageForms(): array
    {
        $forms = [];

        foreach (self::CONTROLLED_LANGUAGES as $language) {
            $name = (string) ($language['name'] ?? '');
            if ($name === '') {
                continue;
            }

            foreach ([
                $language['name'] ?? '',
                $language['iso_639_1'] ?? '',
                $language['iso_639_2'] ?? '',
                ...((array) ($language['aliases'] ?? [])),
            ] as $alias) {
                $alias = rtrim(self::normalizeLanguageMarker((string) $alias), '.');
                if ($alias !== '') {
                    $forms[$alias] = $name;
                }
            }
        }

        return $forms;
    }

    private static function normalizeLanguageMarker(string $value): string
    {
        $normalized = str_replace(["\xc2\xa0", "\u{00a0}"], ' ', $value);
        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;

        return mb_strtolower(trim($normalized));
    }

    public static function countryFromLanguageName(string $name): string
    {
        $language = strtolower(trim($name));

        return match ($language) {
            'dutch' => 'NL',
            'german' => 'DE',
            'english' => 'GB',
            'afrikaans' => 'ZA',
            'swedish' => 'SE',
            'norwegian' => 'NO',
            'danish' => 'DK',
            'icelandic' => 'IS',
            'french' => 'FR',
            'spanish' => 'ES',
            'portuguese' => 'PT',
            'italian' => 'IT',
            'romanian' => 'RO',
            'catalan' => 'ES',
            'galician' => 'ES',
            'polish' => 'PL',
            'czech' => 'CZ',
            'slovak' => 'SK',
            'slovenian' => 'SI',
            'croatian' => 'HR',
            'serbian' => 'RS',
            'ukrainian' => 'UA',
            'russian' => 'RU',
            'bulgarian' => 'BG',
            'macedonian' => 'MK',
            'finnish' => 'FI',
            'estonian' => 'EE',
            'hungarian' => 'HU',
            'latvian' => 'LV',
            'lithuanian' => 'LT',
            'irish' => 'IE',
            'welsh' => 'GB',
            'breton' => 'FR',
            'arabic' => 'SA',
            'hebrew' => 'IL',
            'persian' => 'IR',
            'kurdish' => 'IQ',
            'pashto' => 'AF',
            'urdu' => 'PK',
            'hindi' => 'IN',
            'turkish' => 'TR',
            'azerbaijani' => 'AZ',
            'kazakh' => 'KZ',
            'uzbek' => 'UZ',
            'chinese' => 'CN',
            'japanese' => 'JP',
            'korean' => 'KR',
            'vietnamese' => 'VN',
            'thai' => 'TH',
            'indonesian' => 'ID',
            'malay' => 'MY',
            'tagalog' => 'PH',
            'swahili' => 'TZ',
            'amharic' => 'ET',
            'yoruba' => 'NG',
            'zulu' => 'ZA',
            'hausa' => 'NG',
            'latin' => 'IT',
            'greek' => 'GR',
            default => 'NL',
        };
    }

    public static function uiLocaleFromBibliographicCode(string $lang): string
    {
        return self::UI_LOCALE_MAP[$lang] ?? $lang;
    }
}
