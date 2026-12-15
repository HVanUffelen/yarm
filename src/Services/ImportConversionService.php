<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Role;

class ImportConversionService
{
    public function __construct(private ImportProfileService $importProfileService)
    {
    }

    public function dformats2Mods($sourceText, $sourceFormat)
    {
        $splitPattern = ($sourceFormat == "RIS") ? '/\n|\r\n?/' : ($sourceFormat == "BibTeX" ? ("/,\n|,\r\n|, \r\n|\r\n}\r\n|\r\n/")
            : ($sourceFormat == "Endnote" ? "/\n|\r\n?/" : ($sourceFormat == "ISI" ? "/\n|\r\n?/" : null)));
        $delimiter = ($sourceFormat == "RIS") ? "  -" : ($sourceFormat == "BibTeX" ? "=" : ($sourceFormat == "Endnote" ? " " : ($sourceFormat == "ISI" ? " " : null)));
        $delimiterEnd = $sourceFormat == "RIS" ? "ER" : ($sourceFormat == "BibTeX" || $sourceFormat == "Endnote" ? "" : ($sourceFormat == "ISI" ? "ER" : null));
        $delimiterCountDataset = $sourceFormat == "RIS" ? "ER  -" : ($sourceFormat == "BibTeX" ? "" : ($sourceFormat == "Endnote" ? "" : ($sourceFormat == "ISI" ? "ER" : null)));
        $sc = $sourceFormat == "RIS" || $sourceFormat == "ISI" || $sourceFormat == "BibTeX" ? "" : ($sourceFormat == "Endnote" ? "EN_" : null);

        if ($sourceFormat === "BibTeX") {
            $sourceText = str_replace("\n", "\r\n", $sourceText);
            $sourceText = str_replace("\r\r", "\r", $sourceText);
            $sourceText = preg_replace("/@(.*?){(.*?),\r\n/is", "BTex_Type=$1,\r\nBTex_CiteID=$2,\r\n", $sourceText);
            $sourceText = str_replace("},\r\n}", "}\r\n", $sourceText);
        }

        $resAsXml = $this->generateXml($sourceFormat, $sourceText, $splitPattern, $sc, $delimiter, $delimiterEnd, $delimiterCountDataset);

        $xsl = dirname(__DIR__) . '/Includes/xsl/dforms2mods.xsl';
        libxml_use_internal_errors(true);
        $xmlVersion = simplexml_load_string($resAsXml);
        $modsArray = ExportController::throughXsl($xmlVersion, $xsl, $sourceFormat, "");
        $modsArray = str_replace("xmlns=\"\" ", "", $modsArray);

        return $modsArray;
    }

    public function marc2Mods($sourceText, string $source = '')
    {
        $xsl = dirname(__DIR__) . '/Includes/xsl/marc2Mods.xsl';
        $sourceText = app(ExtensionRegistry::class)->apply('import.marc-source', $sourceText, $source);
        $xmlVersion = simplexml_load_string($sourceText);
        $profile = $this->importProfileService->profileForSource($source);
        $shelfLocationAgency = (string) ($profile['marc_035_shelf_location_agency'] ?? '');
        $modsArray = ExportController::throughXsl($xmlVersion, $xsl, '', $shelfLocationAgency, [
            'marc710CtbContributorOnly' => !empty($profile['marc_710_ctb_contributor_only']) ? '1' : '',
        ]);
        $modsArray = preg_replace('/[\x98\x9C]/u', '', $modsArray);

        return $modsArray;
    }

    public function mods2Yarm($xml, $format, ?string $originalSourceText = null): array
    {
        $xml = $this->normalizeModsNoteBreaks((string) $xml);
        if (strtolower(trim($format)) === 'mods xml') {
            return $this->importModsRecords($xml);
        }
        $xsl = dirname(__DIR__) . '/Includes/xsl/mods2dforms.xsl';
        $xmlVersion = simplexml_load_string($xml);
        $dataArray = ExportController::throughXsl($xmlVersion, $xsl, 'YARM', '');

        $dataArray = str_replace('&lt;', '[', $dataArray);
        $dataArray = str_replace('&gt;', ']', $dataArray);
        $dataArray = explode(";#;", $dataArray);

        $importArray = [];
        $recordCount = 0;
        $roles = Role::roles();
        $languageTargetPresent = false;
        $isMarc = strtolower((string) $format) === 'marc';

        foreach ($dataArray as $data) {
            $temporary = explode(" => ", $data);
            $temporary[0] = preg_replace('/\s+/', '', $temporary[0]);

            if ($temporary[0] == "TYPE") {
                $temporary[1] = ucwords($temporary[1]);
                $languageTargetPresent = false;
                $recordCount++;
            }

            if ($temporary[0] == 'languageTarget' || $temporary[0] == 'languageOriginal') {
                if (!$isMarc && (($temporary[0] == 'languageTarget' && $languageTargetPresent == true) || $temporary[0] == 'languageOriginal')) {
                    $temporary[0] = 'languageOriginal';
                } elseif ($temporary[0] == 'languageTarget') {
                    $temporary[0] = 'languageTarget';
                    $languageTargetPresent = true;
                }

                $languageName = Language::where('code', '=', $temporary[1])->pluck('name')->first();

                if ($languageName != null) {
                    $temporary[1] = $languageName;
                }
            }

            if (!empty($temporary[0]) && !empty($temporary[1])) {
                if ($temporary[0] == "identifier") {
                    $identifier = explode(" -> ", $temporary[1]);
                    $importArray[$recordCount][$temporary[0]][$identifier[0]][] = $identifier[1];
                } else {
                    if (!empty($importArray[$recordCount][$temporary[0]]) && $temporary[0] != "type" && $temporary[0] != "language" && $temporary[0] != "language_original" && $temporary[0] != "year" && $temporary[0] != "year_original_title") {
                        $importArray[$recordCount][$temporary[0]] .= "; " . $temporary[1];
                        if (in_array($temporary[0], ['place','place_original_title'], true)) {
                            $importArray[$recordCount][$temporary[0]] = $this->normalizeImportedValue($temporary[0], $importArray[$recordCount][$temporary[0]]);
                        }
                    } else {
                        if (in_array($temporary[0], $roles, true)) {
                            $importArray[$recordCount][$temporary[0]] = rtrim($temporary[1], ",");
                        } else {
                            $importArray[$recordCount][$temporary[0]] = $this->normalizeImportedValue($temporary[0], $temporary[1]);
                        }
                    }
                }
            }
        }

        $importArray = $this->appendModsPreservationData($importArray, $xml, $format);
        $importArray = $this->appendMarcOriginalLanguageCodes($importArray, (string) $originalSourceText, $format);
        $importArray = $this->appendMarcTitleLanguageMarkers($importArray, (string) $originalSourceText, $format);
        $importArray = $this->appendMarcTranslationEvidence($importArray, (string) $originalSourceText, $format);
        $importArray = $this->appendMarcMaterialTypes($importArray, (string) $originalSourceText, $format);
        $importArray = app(ImportPublicationLanguageEvidence::class)->append($importArray, (string) $originalSourceText, $format);
        $importArray = app(ImportSourceCitationService::class)->extract($importArray, (string) $originalSourceText, $format);

        return $this->appendMarcRecordIdentifiers($importArray, $xml, $format);
    }

    private function normalizeModsNoteBreaks(string $xml): string
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument;
            if (!$document->loadXML($xml, LIBXML_NONET)) {
                return $xml;
            }
            $xpath = new \DOMXPath($document);
            $xpath->registerNamespace('mods', 'http://www.loc.gov/mods/v3');
            $changed = false;
            foreach ($xpath->query('//mods:note//text()') as $text) {
                $value = preg_replace('~<br\s*/?>~i', "\n", $text->nodeValue);
                if ($value !== $text->nodeValue) {
                    $text->nodeValue = $value;
                    $changed = true;
                }
            }
            return $changed ? $document->saveXML() : $xml;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function importModsRecords(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
            if ($document === false || stripos($xml, '<!DOCTYPE') !== false) {
                throw new \InvalidArgumentException('Invalid MODS XML.');
            }
            $document->registerXPathNamespace('mods', 'http://www.loc.gov/mods/v3');
            $records = $document->xpath('/mods:mods | /mods:modsCollection/mods:mods') ?: [];
            if ($records === []) {
                throw new \InvalidArgumentException('No MODS records found.');
            }
            $result = [];
            foreach ($records as $record) {
                // Boundaries come from XML, never from optional typeOfResource
                // or delimiters that can also occur in bibliographic text.
                $recordDocument = new \DOMDocument;
                $recordDocument->appendChild($recordDocument->importNode(dom_import_simplexml($record), true));
                $converted = $this->mods2Yarm($recordDocument->saveXML(), 'MODS');
                $data = array_values($converted)[0] ?? [];
                $record->registerXPathNamespace('mods', 'http://www.loc.gov/mods/v3');
                $data = $this->preserveModsBibliographicText($record, $data);
                $roles = $this->extractMarcRelatorRoles($record);
                if ($roles !== []) {
                    $data['marc_relator_roles'] = $roles;
                }
                $result[count($result) + 1] = $data;
            }
            return $result;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function preserveModsBibliographicText(\SimpleXMLElement $record, array $data): array
    {
        $fields = [
            'title' => 'mods:titleInfo[not(@type)]/mods:title',
            'subtitle' => 'mods:titleInfo[not(@type)]/mods:subTitle',
            'abstract' => 'mods:abstract',
            'physical_description' => 'mods:physicalDescription/mods:extent',
            'source_library' => 'mods:location/mods:physicalLocation',
            'signature' => 'mods:location/mods:shelfLocator',
            'series_title' => 'mods:relatedItem[@type="series"]/mods:titleInfo/mods:title',
            'keywords' => 'mods:subject/mods:topic',
        ];
        foreach ($fields as $field => $path) {
            $nodes = $record->xpath($path) ?: [];
            if ($nodes !== []) {
                $data[$field] = implode('; ', array_map(static fn ($node) => (string) $node, $nodes));
            }
        }
        $origins = $record->xpath('mods:relatedItem[@type="host"]/mods:originInfo[not(@eventType="manufacturer")]') ?: [];
        $origins = $origins ?: ($record->xpath('mods:originInfo[not(@eventType="manufacturer")]') ?: []);
        if ($origins !== []) {
            $origin = $origins[0];
            $origin->registerXPathNamespace('mods', 'http://www.loc.gov/mods/v3');
            foreach (['publisher' => 'mods:publisher', 'place' => 'mods:place/mods:placeTerm[@type="text"]'] as $field => $path) {
                $nodes = $origin->xpath($path) ?: [];
                if ($nodes !== []) {
                    $data[$field] = implode('; ', array_map(static fn ($node) => (string) $node, $nodes));
                }
            }
        }
        $identifiers = [];
        foreach ($record->xpath('mods:identifier') ?: [] as $identifier) {
            $type = strtolower(trim((string) $identifier['type']));
            if ($type !== '' && (string) $identifier !== '') {
                $identifiers[$type][] = (string) $identifier;
            }
        }
        foreach ($record->xpath('mods:location/mods:url') ?: [] as $url) {
            if ((string) $url !== '') {
                $identifiers['url'][] = (string) $url;
            }
        }
        if ($identifiers !== []) {
            $data['identifier'] = $identifiers;
        }
        $notes = [];
        $commentFields = ['comments_on_publication', 'comments_on_preface_postface',
            'comments_on_illustrations', 'comments_on_translation', 'comments_on_year'];
        foreach ($record->xpath('mods:note') ?: [] as $note) {
            $type = (string) $note['type'];
            // Export provenance is technical metadata, not a bibliographic note.
            // The original MODS retains recordInfo/recordChangeDate for consumers.
            if ($type === 'source modification') { continue; }
            if (in_array($type, $commentFields, true)) {
                $data[$type] = isset($data[$type]) ? $data[$type] . '; ' . $note : (string) $note;
            } else {
                $label = match ($type) {
                    'statement of responsibility' => 'Statement of responsibility: ',
                    'bibliography' => 'Bibliography: ',
                    default => $type !== '' ? $type . ': ' : '',
                };
                $notes[] = $label . (string) $note;
            }
        }
        if (($record->xpath('mods:note') ?: []) !== []) {
            unset($data['notes']);
            if ($notes !== []) {
                $data['notes'] = implode('; ', $notes);
            }
        }
        $extents = $record->xpath('mods:part/mods:extent[@unit="page"] | mods:relatedItem[@type="host"]/mods:part/mods:extent[@unit="page"]') ?: [];
        if ($extents !== []) {
            $extent = $extents[0];
            $extent->registerXPathNamespace('mods', 'http://www.loc.gov/mods/v3');
            $list = $extent->xpath('mods:list | mods:total');
            $start = $extent->xpath('mods:start');
            $end = $extent->xpath('mods:end');
            $data['pages'] = $list ? (string) $list[0]
                : ($start ? (string) $start[0] . ($end ? ' - ' . $end[0] : '') : trim((string) $extent));
        }
        return $data;
    }

    private function normalizeImportedValue(string $field, string $value): string
    {
        if (in_array($field, ['place', 'place_original_title'], true)) {
            return implode('; ', array_unique(array_map('trim', explode(';', $value))));
        }

        return rtrim($value, ".");
    }

    private function appendModsPreservationData(array $importArray, string $xml, string $format): array
    {
        if (!in_array(strtolower($format), ['marc', 'mods xml'], true)) {
            return $importArray;
        }

        $previousUseInternalErrors = libxml_use_internal_errors(true);
        $xmlVersion = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseInternalErrors);

        if ($xmlVersion === false) {
            return $importArray;
        }

        $xmlVersion->registerXPathNamespace('mods', 'http://www.loc.gov/mods/v3');
        $modsRecords = $xmlVersion->xpath('//mods:mods') ?: [];

        foreach (array_values($modsRecords) as $index => $modsRecord) {
            $modsRecord->registerXPathNamespace('mods', 'http://www.loc.gov/mods/v3');
            $relatorRoles = $this->extractMarcRelatorRoles($modsRecord);
            if ($relatorRoles !== []) {
                $importArray[$index + 1]['marc_relator_roles'] = $relatorRoles;
            }
        }

        return $importArray;
    }

    private function extractMarcRelatorRoles(\SimpleXMLElement $modsRecord): array
    {
        $roles = [];
        $names = $modsRecord->xpath('mods:name[mods:role/mods:roleTerm[@type="code"]]') ?: [];

        foreach ($names as $name) {
            $name->registerXPathNamespace('mods', 'http://www.loc.gov/mods/v3');
            $nameText = $this->modsNameToText($name);
            if ($nameText === '') {
                continue;
            }

            $codeTerms = $name->xpath('mods:role/mods:roleTerm[@type="code"]') ?: [];
            $labelTerms = $name->xpath('mods:role/mods:roleTerm[@type="text"]') ?: [];
            $label = trim((string) ($labelTerms[0] ?? ''));

            foreach ($codeTerms as $codeTerm) {
                $code = trim((string) $codeTerm);
                if ($code === '') {
                    continue;
                }

                $roles[] = [
                    'code' => $code,
                    'label' => $label,
                    'name' => $nameText,
                ];
            }
        }

        return $roles;
    }

    private function modsNameToText(\SimpleXMLElement $name): string
    {
        $family = trim((string) ($name->xpath('mods:namePart[@type="family"]')[0] ?? ''));
        $givenParts = array_filter(array_map(
            static fn ($part) => trim((string) $part),
            $name->xpath('mods:namePart[@type="given"]') ?: []
        ));

        if ($family !== '') {
            $given = implode(' ', $givenParts);

            return trim($family . ($given !== '' ? ', ' . $given : ''));
        }

        $nameParts = array_filter(array_map(
            static fn ($part) => trim((string) $part),
            $name->xpath('mods:namePart[not(@type)]') ?: []
        ));

        return trim(implode(' ', $nameParts));
    }

    private function appendMarcMaterialTypes(array $importArray, string $sourceText, string $format): array
    {
        if (strtolower($format) !== 'marc' || trim($sourceText) === '') {
            return $importArray;
        }

        $previous = libxml_use_internal_errors(true);
        try {
            $document = simplexml_load_string($sourceText, \SimpleXMLElement::class, LIBXML_NONET);
            if ($document === false) {
                return $importArray;
            }
            $document->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
            $records = $document->xpath('//marc:record') ?: $document->xpath('//record') ?: [];
            foreach (array_values($records) as $index => $record) {
                if (!isset($importArray[$index + 1])) {
                    continue;
                }
                $record->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
                $fields = $record->xpath('marc:datafield[@tag="340"]/marc:subfield[@code="a"]')
                    ?: $record->xpath('datafield[@tag="340"]/subfield[@code="a"]') ?: [];
                $values = array_values(array_unique(array_filter(array_map(
                    static fn ($value): string => trim((string) $value), $fields
                ), static fn (string $value): bool => $value !== '')));
                if ($values !== []) {
                    $importArray[$index + 1]['marc_340_types'] = $values;
                }
            }
            return $importArray;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function appendMarcRecordIdentifiers(array $importArray, string $xml, string $format): array
    {
        if (strtolower($format) !== 'marc') {
            return $importArray;
        }

        $previousUseInternalErrors = libxml_use_internal_errors(true);
        $xmlVersion = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseInternalErrors);

        if ($xmlVersion === false) {
            return $importArray;
        }

        $xmlVersion->registerXPathNamespace('mods', 'http://www.loc.gov/mods/v3');
        $modsRecords = $xmlVersion->xpath('//mods:mods') ?: [];

        foreach (array_values($modsRecords) as $index => $modsRecord) {
            $modsRecord->registerXPathNamespace('mods', 'http://www.loc.gov/mods/v3');
            $recordIdentifiers = $modsRecord->xpath('mods:recordInfo/mods:recordIdentifier') ?: [];
            $recordIdentifier = $recordIdentifiers[0] ?? null;

            if ($recordIdentifier === null) {
                continue;
            }

            $identifier = trim((string) $recordIdentifier);
            if ($identifier === '') {
                continue;
            }

            $recordNumber = $index + 1;
            $importArray[$recordNumber]['marc_record_identifier'] = $identifier;
            // MARC 856 indicator 2 is a related resource, not asserted full text.
            // Preserve its URL and source label outside the primary location.
            foreach ($modsRecord->xpath('mods:relatedItem/mods:location/mods:url') ?: [] as $relatedUrl) {
                $url = trim((string) $relatedUrl);
                if (!preg_match('~^https?://~i', $url)) continue;
                $label = trim((string) ($relatedUrl['displayLabel'] ?? ''));
                $value = 'Related resource'.($label !== '' ? ': '.$label : '').'. Url: '.$url;
                $importArray[$recordNumber]['identifier']['url'][] = $value;
            }

            $source = trim((string) ($recordIdentifier['source'] ?? ''));
            if ($source !== '') {
                $importArray[$recordNumber]['marc_record_identifier_source'] = $source;
            }
        }

        return $importArray;
    }

    private function appendMarcTitleLanguageMarkers(array $importArray, string $sourceText, string $format): array
    {
        if (strtolower($format) !== 'marc' || trim($sourceText) === '') {
            return $importArray;
        }

        $previousUseInternalErrors = libxml_use_internal_errors(true);
        $xmlVersion = simplexml_load_string($sourceText);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseInternalErrors);

        if ($xmlVersion === false) {
            return $importArray;
        }

        $xmlVersion->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
        $records = $xmlVersion->xpath('//marc:record') ?: $xmlVersion->xpath('//record') ?: [];

        foreach (array_values($records) as $index => $record) {
            $record->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
            $markers = $record->xpath('marc:datafield[@tag="130" or @tag="240"]/marc:subfield[@code="l"]')
                ?: $record->xpath('datafield[@tag="130" or @tag="240"]/subfield[@code="l"]')
                ?: [];

            $values = [];
            foreach ($markers as $marker) {
                $value = trim(preg_replace('/\s+/u', ' ', (string) $marker) ?? (string) $marker);
                if ($value !== '') {
                    $values[$value] = true;
                }
            }

            if ($values !== []) {
                $importArray[$index + 1]['marc_title_language_markers'] = array_keys($values);
            }
        }

        return $importArray;
    }

    private function appendMarcOriginalLanguageCodes(array $importArray, string $sourceText, string $format): array
    {
        if (strtolower($format) !== 'marc' || trim($sourceText) === '') {
            return $importArray;
        }

        $previousUseInternalErrors = libxml_use_internal_errors(true);
        $xmlVersion = simplexml_load_string($sourceText);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseInternalErrors);

        if ($xmlVersion === false) {
            return $importArray;
        }

        $xmlVersion->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
        $records = $xmlVersion->xpath('//marc:record') ?: $xmlVersion->xpath('//record') ?: [];

        foreach (array_values($records) as $index => $record) {
            $record->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
            $languageCodes = $record->xpath('marc:datafield[@tag="041"]/marc:subfield[@code="h"]')
                ?: $record->xpath('datafield[@tag="041"]/subfield[@code="h"]')
                ?: [];

            $languages = [];
            foreach ($languageCodes as $languageCode) {
                $code = trim((string) $languageCode);
                if ($code === '') {
                    continue;
                }

                $languageName = Language::where('code', '=', $code)->pluck('name')->first();
                if ($languageName !== null) {
                    $languages[$languageName] = true;
                }
            }

            if ($languages !== [] && empty($importArray[$index + 1]['languageOriginal'])) {
                $importArray[$index + 1]['languageOriginal'] = implode('; ', array_keys($languages));
            }
        }

        return $importArray;
    }

    private function appendMarcTranslationEvidence(array $importArray, string $sourceText, string $format): array
    {
        if (strtolower($format) !== 'marc' || trim($sourceText) === '') {
            return $importArray;
        }

        $previousUseInternalErrors = libxml_use_internal_errors(true);
        $xmlVersion = simplexml_load_string($sourceText);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseInternalErrors);

        if ($xmlVersion === false) {
            return $importArray;
        }

        $xmlVersion->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
        $records = $xmlVersion->xpath('//marc:record') ?: $xmlVersion->xpath('//record') ?: [];

        foreach (array_values($records) as $index => $record) {
            $record->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
            $fields = $record->xpath('marc:datafield[@tag="041"]') ?: $record->xpath('datafield[@tag="041"]') ?: [];
            $hasTranslationIndicator = false;
            $hasOriginalLanguage = false;
            $languageCodes = [];
            $hasTranslatorRelator = false;
            $hasTranslationNote = false;
            $hasOriginalTitleNote = false;
            $hasAddedEntryLanguage = false;

            foreach ($fields as $field) {
                $field->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
                $indicator = trim((string) ($field['ind1'] ?? ''));
                if ($indicator === '1') {
                    $hasTranslationIndicator = true;
                }

                $originalLanguages = $field->xpath('marc:subfield[@code="h"]') ?: $field->xpath('subfield[@code="h"]') ?: [];
                if ($originalLanguages !== []) {
                    $hasOriginalLanguage = true;
                }

                $targetLanguages = $field->xpath('marc:subfield[@code="a"]') ?: $field->xpath('subfield[@code="a"]') ?: [];
                foreach ($targetLanguages as $targetLanguage) {
                    $code = trim((string) $targetLanguage);
                    if ($code !== '') {
                        $languageCodes[$code] = true;
                    }
                }
            }

            $relators = $record->xpath('marc:datafield/marc:subfield[@code="4"]') ?: $record->xpath('datafield/subfield[@code="4"]') ?: [];
            foreach ($relators as $relator) {
                if (strtolower(trim((string) $relator)) === 'trl') {
                    $hasTranslatorRelator = true;
                    break;
                }
            }

            $noteFields = $record->xpath('marc:datafield[@tag="500" or @tag="546"]') ?: $record->xpath('datafield[@tag="500" or @tag="546"]') ?: [];
            foreach ($noteFields as $field) {
                $field->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
                $text = $this->marcFieldText($field);
                if ($this->looksLikeTranslationNote($text)) {
                    $hasTranslationNote = true;
                    break;
                }
            }

            $titleVariantFields = $record->xpath('marc:datafield[@tag="246"]') ?: $record->xpath('datafield[@tag="246"]') ?: [];
            foreach ($titleVariantFields as $field) {
                $field->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
                $text = $this->marcFieldText($field);
                if (preg_match('/\b(?:original(?:titel| title)?|orig(?:\.|inal)? title|titel der vorlage|einheitssachtitel)\b/iu', $text)) {
                    $hasOriginalTitleNote = true;
                    break;
                }
            }

            $addedEntryFields = $record->xpath('marc:datafield[@tag="700" or @tag="710" or @tag="711" or @tag="730"]')
                ?: $record->xpath('datafield[@tag="700" or @tag="710" or @tag="711" or @tag="730"]')
                ?: [];
            foreach ($addedEntryFields as $field) {
                $field->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
                $titles = $field->xpath('marc:subfield[@code="t"]') ?: $field->xpath('subfield[@code="t"]') ?: [];
                $languages = $field->xpath('marc:subfield[@code="l"]') ?: $field->xpath('subfield[@code="l"]') ?: [];
                if ($titles !== [] && $languages !== []) {
                    $hasAddedEntryLanguage = true;
                    break;
                }
            }

            $recordNumber = $index + 1;
            $importArray[$recordNumber]['marc_is_translation'] = $hasTranslationIndicator || $hasOriginalLanguage;
            // Record-level source fields only: component notes and contents do
            // not establish one original language for the whole publication.
            $hintTexts = [];
            $hintFields = $record->xpath('marc:datafield[@tag="245" or @tag="500" or @tag="546"]')
                ?: $record->xpath('datafield[@tag="245" or @tag="500" or @tag="546"]') ?: [];
            foreach ($hintFields as $hintField) {
                $hintField->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
                $hintText = $this->marcFieldText($hintField);
                if (!preg_match('/\bEnthält\s+Expressionen\b/iu', $hintText)) $hintTexts[] = $hintText;
            }
            $importArray[$recordNumber]['marc_record_language_hint_text'] = implode("\n", $hintTexts);
            $importArray[$recordNumber]['marc_has_translator_relator'] = $hasTranslatorRelator;
            $importArray[$recordNumber]['marc_language_code_count'] = count($languageCodes);
            $importArray[$recordNumber]['marc_target_language_source'] = $languageCodes !== []
                ? 'MARC 041$a'
                : $this->marc008LanguageSource($record);
            $importArray[$recordNumber]['marc_has_translation_note'] = $hasTranslationNote;
            $importArray[$recordNumber]['marc_has_original_title_note'] = $hasOriginalTitleNote;
            $importArray[$recordNumber]['marc_has_added_entry_language'] = $hasAddedEntryLanguage;

            if ($hasTranslationIndicator) {
                $importArray[$recordNumber]['marc_translation_evidence'][] = '041 indicator 1';
            }

            if ($hasOriginalLanguage) {
                $importArray[$recordNumber]['marc_translation_evidence'][] = '041$h';
            }

            if ($hasTranslatorRelator) {
                $importArray[$recordNumber]['marc_translation_evidence'][] = 'relator trl';
            }

            if (count($languageCodes) > 1) {
                $importArray[$recordNumber]['marc_translation_evidence'][] = 'multiple 041$a';
            }

            if ($hasTranslationNote) {
                $importArray[$recordNumber]['marc_translation_evidence'][] = '500/546 translation note';
            }

            if ($hasOriginalTitleNote) {
                $importArray[$recordNumber]['marc_translation_evidence'][] = '246 original title note';
            }

            if ($hasAddedEntryLanguage) {
                $importArray[$recordNumber]['marc_translation_evidence'][] = 'added entry title language';
            }
        }

        return $importArray;
    }

    private function marc008LanguageSource(\SimpleXMLElement $record): string
    {
        $fields = $record->xpath('marc:controlfield[@tag="008"]') ?: $record->xpath('controlfield[@tag="008"]') ?: [];
        $field = trim((string) ($fields[0] ?? ''));

        return strlen($field) >= 38 && trim(substr($field, 35, 3)) !== ''
            ? 'MARC 008/35-37'
            : 'imported language field';
    }

    private function marcFieldText(\SimpleXMLElement $field): string
    {
        $values = [];
        foreach (($field->xpath('marc:subfield') ?: $field->xpath('subfield') ?: []) as $subfield) {
            $values[] = trim((string) $subfield);
        }

        return trim(implode(' ', $values));
    }

    private function looksLikeTranslationNote(string $text): bool
    {
        if ($text === '') {
            return false;
        }

        return preg_match('/\b(?:translation of|translated from|transl\. from|übers\.?|uebers\.?|übersetzt|uebersetzt|übertr\.?|uebertr\.?|traduit(?:e|s|es)?\s+d(?:e|u|es|\'|’)|vertaald\s+uit|vertaling\s+uit|in\s+linguam\s+\p{L}+\s+translat(?:um|us|a))\b/iu', $text) === 1;
    }

    private function generateXml($sourceFormat, $sourceText, $splitPattern, $sc, $delimiter, $delimiterEnd, $delimiterCountDataset)
    {
        $resAsXml = "<Collection>\n<DataSet>\n";
        $lines = preg_split($splitPattern, $sourceText);
        $lines = ($sourceFormat == "ISI") ? $this->makeMeAu4Isi($lines)
            : (($sourceFormat == "BibTeX") ? preg_replace("/{(.*?)}/is", "$1", $lines)
                : (($sourceFormat == "RIS") ? preg_replace("/ER  -\s/", "ER  -", $lines)
                    : $lines));

        $numberOfDataSets = count(array_keys($lines, $delimiterCountDataset)) + 1;
        $count = 0;
        foreach ($lines as $line) {
            if ($sourceFormat == 'ISI') {
                if ($line == 'ER') {
                    $data[0] = 'ER';
                    $data[1] = '';
                } else {
                    $data = explode($delimiter, $line, 2);
                }
            } else {
                $data = explode($delimiter, $line, 2);
            }

            if ($line !== '' && $line !== '}') {
                if ($sourceFormat == "Endnote") {
                    $data[0] = str_replace("%", "", $data[0]);
                }
                $resAsXml .= "<" . $sc . trim($data[0]) . ">";
                $resAsXml .= trim($data[1]);
                $resAsXml .= "</" . $sc . trim($data[0]) . ">\n";
            }

            if ($numberOfDataSets > 1 && $count < $numberOfDataSets - 1) {
                if (substr($data[0], 0, strlen($data[0])) == $delimiterEnd) {
                    $resAsXml .= "</DataSet>\n<DataSet>\n";
                    $count++;
                }
            }
        }

        $resAsXml .= "</DataSet>\n</Collection>";
        $resAsXml = str_replace("EN_@", "EN_AT", $resAsXml);
        $resAsXml = str_replace("EN_&amp;", "EN_AN", $resAsXml);
        $resAsXml = str_replace("EN_&", "EN_AN", $resAsXml);
        $resAsXml = str_replace("&", "&amp;", $resAsXml);
        $resAsXml = str_replace("EN_?", "EN_QU", $resAsXml);
        $resAsXml = str_replace("EN_#", "EN_DC", $resAsXml);
        if ($sourceFormat == "RIS") {
            $resAsXml = str_replace("T1>", "TI>", $resAsXml);
            $resAsXml = str_replace("T2>", "JO>", $resAsXml);
            $resAsXml = str_replace("<Y1>", "<PY>", $resAsXml);
            $resAsXml = str_replace("</Y1>", "</PY>", $resAsXml);
            $resAsXml = str_replace("A1>", "AU>", $resAsXml);
            $resAsXml = str_replace("<DataSet>\n</DataSet>\n", "", $resAsXml);
        }

        return $resAsXml;
    }

    private function makeMeAu4Isi($lines): array
    {
        $count = 0;
        $data = [];

        foreach ($lines as $line) {
            if (substr($line, 0, 1) == " ") {
                if (substr($data[$count - 1], 0, 2) == "AU") {
                    $data[$count] = "AU " . trim($line);
                    $count++;
                } else {
                    $data[$count - 1] .= $line;
                }
                $data[$count - 1] = trim($data[$count - 1]);
            } else {
                $data[$count] = $line;
                $count++;
            }
        }

        return $data;
    }
}
