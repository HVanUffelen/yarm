<?php
namespace Yarm\Yarm\Services;

/** Forward-only MARCXML reader. No whole-file DOM, strings or record arrays. */
class BulkMarcReader
{
    public const MAX_RECORD_BYTES = 2097152;

    public function records(string $path): \Generator
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $reader = new \XMLReader;
        try {
            if (!$reader->open($path, null, LIBXML_NONET)) throw new \RuntimeException('Cannot open MARCXML source.');
            $position = 0; $root = null;
            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::DOC_TYPE) throw new \RuntimeException('DTD declarations are not supported.');
                if ($reader->nodeType === \XMLReader::ELEMENT && $reader->depth === 0) {
                    $root=$reader->localName;
                    if (!in_array($root,['collection','record'],true) || !in_array($reader->namespaceURI,['','http://www.loc.gov/MARC21/slim'],true)) throw new \RuntimeException('Expected a MARCXML collection or record.');
                }
                if ($reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== 'record') continue;
                if ($reader->depth !== ($root==='record'?0:1)) throw new \RuntimeException('Nested MARC records are not supported.');
                if (!in_array($reader->namespaceURI, ['', 'http://www.loc.gov/MARC21/slim'], true)) throw new \RuntimeException('Unsupported record namespace.');
                $xml = $reader->readOuterXml();
                if ($xml === '') throw new \RuntimeException('Malformed MARC record.');
                if (strlen($xml) > self::MAX_RECORD_BYTES) throw new \RuntimeException('MARC record exceeds the 2 MiB limit.');
                $doc = new \DOMDocument;
                if (!$doc->loadXML($xml, LIBXML_NONET)) throw new \RuntimeException('Malformed MARC record.');
                $xp = new \DOMXPath($doc);
                $values = static fn ($query) => array_values(array_unique(array_filter(array_map(
                    static fn ($node) => trim($node->textContent), iterator_to_array($xp->query($query))))));
                $ids = $values('/*[local-name()="record"]/*[local-name()="controlfield"][@tag="001"]');
                if (count($ids) !== 1 || strlen($ids[0]) > 190) throw new \RuntimeException('Every bulk MARC record needs one unique 001 identifier (at most 190 bytes).');
                $aliases = array_merge($ids, $values('/*/*[local-name()="controlfield"][@tag="009"]'),
                    $values('/*/*[local-name()="datafield"][@tag="035"]/*[local-name()="subfield"][@code="a"]'));
                $hosts = $values('/*/*[local-name()="datafield"][@tag="773"]/*[local-name()="subfield"][@code="w"]');
                yield ['position'=>++$position,'source_id'=>$ids[0], 'xml'=>$xml,
                    'sha256'=>hash('sha256',$xml), 'aliases'=>array_unique($aliases), 'hosts'=>$hosts];
            }
            if (libxml_get_errors() !== [] || $position === 0) throw new \RuntimeException('Source is empty or malformed MARCXML.');
        } finally {
            $reader->close(); libxml_clear_errors(); libxml_use_internal_errors($previous);
        }
    }
}
