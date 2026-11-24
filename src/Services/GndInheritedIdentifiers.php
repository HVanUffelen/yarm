<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Name;

/** Plan missing display identifiers without losing their source attribution. */
class GndInheritedIdentifiers
{
    public const FIELDS = ['VIAF'=>'VIAF_id', 'Wikidata'=>'WIKIDATA_id', 'ISNI'=>'ISNI_id', 'ORCID'=>'ORCID_id'];

    public function plan(Name $name, array $links, array $previous = [], bool $allowWikidata = true): array
    {
        $updates = $provenance = $conflicts = $candidates = [];
        foreach (self::FIELDS as $authority=>$field) {
            $old = $previous[$field] ?? null;
            if (is_array($old) && ($old['asserted_by'] ?? '') === 'GND'
                && ($old['verification'] ?? '') === 'inherited'
                && trim((string)$name->$field) !== ''
                && trim((string)$name->$field) === ($old['identifier'] ?? null)) {
                $provenance[$field] = $old;
            }
        }
        foreach ($links as $link) {
            if (!is_array($link) || ($link['asserted_by'] ?? '') !== 'GND'
                || ($link['verification'] ?? '') !== 'inherited') continue;
            $authority = $link['authority'] ?? '';
            $field = self::FIELDS[$authority] ?? null;
            $id = $link['identifier'] ?? null;
            $pattern = match ($authority) {
                'VIAF'=>'/^[1-9][0-9]*$/D', 'Wikidata'=>'/^Q[1-9][0-9]*$/D',
                'ISNI'=>'/^[0-9]{15}[0-9X]$/D',
                'ORCID'=>'/^[0-9]{4}-[0-9]{4}-[0-9]{4}-[0-9]{3}[0-9X]$/D',
                default=>null,
            };
            if (!$field || !is_string($id) || !$pattern || !preg_match($pattern,$id)) continue;
            if ($authority === 'Wikidata' && !$allowWikidata) continue;
            $candidates[$field][$id] = $link;
        }
        foreach ($candidates as $field=>$values) {
            $existing = trim((string)$name->$field);
            if (count($values) !== 1) {
                $conflicts[$field] = ['retained'=>$existing, 'gnd'=>implode(';',array_keys($values)), 'reason'=>'ambiguous_identifier'];
                continue;
            }
            $id = (string)array_key_first($values);
            if ($existing === '') {
                $updates[$field] = $id;
                $provenance[$field] = $values[$id];
            } elseif ($existing !== $id) {
                $conflicts[$field] = ['retained'=>$existing, 'gnd'=>$id];
            }
        }
        return compact('updates','provenance','conflicts');
    }
}
