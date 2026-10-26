<?php

namespace Yarm\Yarm\Services;

class ImportSourceCitationService
{
    public const START = '[YARM_MARC_510_START]';
    public const END = '[YARM_MARC_510_END]';

    public function extract(array $items, string $source, string $format): array
    {
        if (strtolower($format) !== 'marc' || trim($source) === '') {
            return $items;
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $doc = new \DOMDocument;
            if (!$doc->loadXML($source, LIBXML_NONET)) {
                return $items;
            }
            $xpath = new \DOMXPath($doc);
            $xpath->registerNamespace('m', 'http://www.loc.gov/MARC21/slim');
            $records = $xpath->query('//m:record | //record');
            foreach ($records as $index => $record) {
                if (!isset($items[$index + 1])) {
                    continue;
                }
                $fields = $xpath->query('m:datafield[@tag="510"] | datafield[@tag="510"]', $record);
                $citations = [];
                foreach ($fields as $position => $field) {
                    $subfields = [];
                    foreach ($xpath->query('m:subfield | subfield', $field) as $subfield) {
                        $subfields[] = ['code' => $subfield->getAttribute('code'), 'value' => $subfield->textContent];
                    }
                    $citations[] = ['position' => $position + 1, 'ind1' => $field->getAttribute('ind1'),
                        'ind2' => $field->getAttribute('ind2'), 'subfields' => $subfields];
                }
                if ($citations !== []) {
                    $items[$index + 1]['marc_510_citations'] = $citations;
                }
            }
            return $items;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public function appendToNotes(string $notes, array $data, string $sourceProfile): string
    {
        $citations = $data['marc_510_citations'] ?? [];
        if ($citations === []) {
            return $notes;
        }
        $lines = ['Related citations / reviews (MARC 510)'];
        foreach ($citations as $citation) {
            $parts = [];
            foreach ($citation['subfields'] as $subfield) {
                $value = preg_replace('~<br\s*/?>~i', "\n", $subfield['value']);
                $parts[] = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
            $lines[] = $citation['position'] . '. ' . implode(' — ', $parts);
        }
        $payload = ['version' => 1, 'source_profile' => $sourceProfile,
            'record_identifier' => $data['marc_record_identifier'] ?? null,
            'record_identifier_source' => $data['marc_record_identifier_source'] ?? null,
            'citations' => $citations];
        // Keep source evidence separate from removable importer-change notes.
        // Hex escaping prevents source HTML from becoming active note markup.
        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $lines[] = "\nSource citation data for later review\n" . self::START . "\n```json\n" . $json . "\n```\n" . self::END;
        return trim($notes . "\n\n" . implode("\n", $lines));
    }

    public function readFromNotes(string $notes): ?array
    {
        $pattern = '/' . preg_quote(self::START, '/') . '\s*```json\s*\n(.*?)\n```\s*' . preg_quote(self::END, '/') . '/su';
        if (!preg_match($pattern, str_replace("\r\n", "\n", $notes), $match)) {
            return app(ExtensionRegistry::class)->apply('import.source-citations', null, $notes);
        }
        return json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
    }
}
