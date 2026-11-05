<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Identifier_type;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\License;
use Illuminate\Validation\ValidationException;

class ModsExportDatasetService
{
    public function prepare(Ref $ref): array
    {
        $data = app(ImportNoteService::class)->prepareForExport($ref)->prepareDataset(false, false);
        // Identity comes from the selected model, never a joined row or filename.
        $data['id'] = $ref->id;
        // A source-record timestamp, never the export/import clock or a stale prepared value.
        $data['modified_date'] = $ref->updated_at?->toIso8601String() ?? '';
        $data['mods_id'] = (int) $ref->id > 0 ? 'YARM_'.$ref->id : '';
        unset($data['file_license']); // Reference-only exports have no selected file rights.
        // prepareDataset uses a display placeholder for an unresolved source language.
        // It is not bibliographic evidence for an original publication in MODS.
        if (strcasecmp(trim((string) ($data['language_source'] ?? '')), 'Unknown') === 0) {
            $data['language_source'] = '';
        }
        $secondary = in_array($data['primarytxt'] ?? $ref->primarytxt, [false, 'false', 0, '0'], true);
        $classification = $data['primarytxt'] ?? $ref->primarytxt;
        $data['mods_classification'] = $secondary ? 'secondary'
            : (in_array($classification, [true, 'true', 1, '1'], true) ? 'primary' : '');
        $hasOriginalPublication = false;
        foreach (['orig_title', 'year_original_title', 'publisher_original_title', 'place_original_title'] as $field) {
            if (!in_array(trim((string) ($data[$field] ?? '')), ['', '0'], true)) {
                $hasOriginalPublication = true;
                break;
            }
        }
        // Secondary literature's source language alone is not a translation assertion.
        // Keep the source value intact; this flag controls only the MODS related item.
        $data['mods_emit_original'] = $secondary && !$hasOriginalPublication ? 'no' : 'yes';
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

    public function prepareForFile(Ref $ref, int $fileId): array
    {
        $file = File::find($fileId);
        if ((int) $ref->id < 1 || $fileId < 1 || !$file || (int) $file->ref_id !== (int) $ref->id) {
            throw ValidationException::withMessages(['fileId' => 'The selected export file must belong to the reference.']);
        }
        $licence = trim((string) License::where('id', $file->license_id)->value('name'));
        if ($licence === '') { throw ValidationException::withMessages(['fileId' => 'The selected export file has no recorded licence.']); }
        $data = $this->prepare($ref);
        $data['file_license'] = $licence;
        $data['mods_id'] = 'YARM_'.$ref->id.'_'.$file->id;
        return $data;
    }
}
