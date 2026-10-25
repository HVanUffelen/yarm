<?php

namespace Yarm\Yarm\Services;

class ImportPublicationLanguageEvidence
{
    public function append(array $items, string $source, string $format): array
    {
        if (strtolower($format) !== 'marc' || trim($source) === '') return $items;
        $previous = libxml_use_internal_errors(true);
        try {
            $doc = new \DOMDocument;
            if (!$doc->loadXML($source, LIBXML_NONET)) return $items;
            $xpath = new \DOMXPath($doc);
            $xpath->registerNamespace('m', 'http://www.loc.gov/MARC21/slim');
            foreach ($xpath->query('//m:record | //record') as $index => $record) {
                if (!isset($items[$index + 1])) continue;
                $values = [];
                foreach ($xpath->query('m:datafield[@tag="041"]/m:subfield[@code="a"] | datafield[@tag="041"]/subfield[@code="a"]', $record) as $field) {
                    $values[] = ['field'=>'041$a', 'value'=>$field->textContent];
                }
                foreach ($xpath->query('m:controlfield[@tag="008"] | controlfield[@tag="008"]', $record) as $field) {
                    if (strlen($field->textContent) >= 38) $values[] = ['field'=>'008/35-37', 'value'=>substr($field->textContent, 35, 3)];
                }
                $notes = [];
                foreach ($xpath->query('m:datafield[@tag="546"]/m:subfield | datafield[@tag="546"]/subfield', $record) as $field) $notes[] = $field->textContent;
                $items[$index + 1]['publication_language_evidence'] = ['values'=>$values, 'language_notes'=>$notes];
            }
            return $items;
        } finally {
            libxml_clear_errors(); libxml_use_internal_errors($previous);
        }
    }
}
