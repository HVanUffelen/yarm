<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Identifier_type;
use Yarm\Yarm\Models\Ref;

class ModsExportDatasetService
{
    public function prepare(Ref $ref): array
    {
        $data = app(ImportNoteService::class)->prepareForExport($ref)->prepareDataset(false, false);
        // prepareDataset uses a display placeholder for an unresolved source language.
        // It is not bibliographic evidence for an original publication in MODS.
        if (strcasecmp(trim((string) ($data['language_source'] ?? '')), 'Unknown') === 0) {
            $data['language_source'] = '';
        }
        $identifiers = $ref->relationLoaded('identifiers') ? $ref->getRelation('identifiers')
            : ($ref->exists ? $ref->identifiers()->get() : collect());
        if ($identifiers->isEmpty()) {
            return $data;
        }
        $types = Identifier_type::whereIn('id', $identifiers->pluck('identifier_type_id'))->pluck('name', 'id');
        foreach ($identifiers as $identifier) {
            $type = strtolower((string) ($types[$identifier->identifier_type_id] ?? ''));
            if (!in_array($type, ['isbn', 'issn', 'doi', 'urn'], true) || trim((string) $identifier->value) === '') {
                continue;
            }
            // DOI and URLs are also present in prepareDataset. Use one export
            // representation per identifier, preserving repeated values.
            if ($type === 'doi') {
                $data['doi'] = array_values(array_unique(array_merge((array) ($data['doi'] ?? []), [$identifier->value])));
            } else {
                $data['bibliographic_identifiers'][] = ['kind' => strtoupper($type), 'value' => $identifier->value];
            }
        }
        return $data;
    }
}
