<?php
namespace Yarm\Yarm\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use RuntimeException;

/** File-specific rights and preservation of source-owned TEI header evidence. */
class TeiHeaderMetadataService
{
    private const MODS = 'http://www.loc.gov/mods/v3';

    public static function withFileLicence(string $xml, string $licence): string
    {
        $doc = self::document($xml);
        $xp = new DOMXPath($doc);
        $xp->registerNamespace('mods', self::MODS);
        $records = $xp->query('/mods:modsCollection/mods:mods | /mods:mods');
        if ($records->length === 0) {
            throw new RuntimeException('Generated embedded metadata has no MODS record.');
        }
        foreach ($records as $record) {
            foreach (iterator_to_array($xp->query('mods:accessCondition[@type="use and reproduction"] | mods:accesscondition[@type="use and reproduction"]', $record)) as $old) {
                $record->removeChild($old);
            }
            $rights = $doc->createElementNS(self::MODS, 'accessCondition');
            $rights->setAttribute('type', 'use and reproduction');
            $rights->appendChild($doc->createTextNode($licence));
            $record->appendChild($rights);
        }
        return $doc->saveXML();
    }

    public static function preserveEvidence(DOMElement $original, DOMElement $replacement): void
    {
        $doc = $replacement->ownerDocument;
        foreach ($original->childNodes as $section) {
            if (!$section instanceof DOMElement || in_array($section->localName, ['fileDesc', 'xenoData'], true)) {
                continue;
            }
            $matches = [];
            foreach ($replacement->childNodes as $candidate) {
                if ($candidate instanceof DOMElement && $candidate->localName === $section->localName
                    && $candidate->namespaceURI === $section->namespaceURI) {
                    $matches[] = $candidate;
                }
            }
            if (!$matches) {
                // revisionDesc belongs after the descriptive sections in a TEI header.
                $before = null;
                if ($section->localName !== 'revisionDesc') {
                    foreach ($replacement->childNodes as $candidate) {
                        if ($candidate instanceof DOMElement && $candidate->localName === 'revisionDesc') {
                            $before = $candidate;
                            break;
                        }
                    }
                }
                $replacement->insertBefore($doc->importNode($section, true), $before);
            } elseif ($section->localName === 'encodingDesc' && count($matches) === 1) {
                foreach ($section->childNodes as $child) {
                    if (!$child instanceof DOMElement) {
                        continue;
                    }
                    $found = false;
                    foreach ($matches[0]->childNodes as $candidate) {
                        if ($candidate instanceof DOMElement && self::equivalent($child, $candidate)) {
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $matches[0]->appendChild($doc->importNode($child, true));
                    }
                }
            } elseif (count($matches) !== 1 || !self::equivalent($section, $matches[0])) {
                throw new RuntimeException('Conflicting retained TEI header section: '.$section->localName.'. Original file was not changed.');
            }
        }
    }

    /** Expanded names matter; namespace prefixes and XML indentation do not. */
    public static function equivalent(DOMNode $a, DOMNode $b): bool
    {
        return self::structure($a) === self::structure($b);
    }

    public static function semanticHash(DOMNode $node): string
    {
        return hash('sha256', json_encode(self::structure($node), JSON_THROW_ON_ERROR));
    }

    private static function structure(DOMNode $node): array
    {
        if (!$node instanceof DOMElement) {
            return [$node->nodeType, $node->nodeValue];
        }
        $attributes = [];
        foreach ($node->attributes as $attribute) {
            if ($attribute->namespaceURI !== 'http://www.w3.org/2000/xmlns/') {
                $attributes['{'.$attribute->namespaceURI.'}'.$attribute->localName] = $attribute->value;
            }
        }
        ksort($attributes);
        $children = [];
        $mixed = false;
        foreach ($node->childNodes as $child) {
            if (in_array($child->nodeType, [XML_TEXT_NODE, XML_CDATA_SECTION_NODE], true) && trim($child->nodeValue) !== '') {
                $mixed = true;
            }
        }
        foreach ($node->childNodes as $child) {
            if (!$mixed && $child->nodeType === XML_TEXT_NODE && trim($child->nodeValue) === '') {
                continue;
            }
            $children[] = self::structure($child);
        }
        return ['{'.$node->namespaceURI.'}'.$node->localName, $attributes, $children];
    }

    private static function document(string $xml): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $doc = new DOMDocument();
            $doc->preserveWhiteSpace = true;
            if (!$doc->loadXML($xml, LIBXML_NONET) || $doc->doctype) {
                throw new RuntimeException('Invalid embedded MODS; original file was not changed.');
            }
            return $doc;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
