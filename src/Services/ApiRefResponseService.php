<?php

namespace Yarm\Yarm\Services;

class ApiRefResponseService
{
    public function addInfoForResponse($ref)
    {
        $ref = app(ImportNoteService::class)->prepareForExport($ref)->withoutRelations();

        foreach ($ref->getAttributes() as $key => $value) {
            if ($value == null) {
                unset($ref->$key);
            }
        }

        $ref->relNames = $ref->RolesWithNames(true);
        $ref->relGroups = $ref->groups()->pluck('group_id');
        $ref->relKeywords = $ref->keywords4Api()->get()->makeHidden('pivot')->toArray();
        $ref->relIdentifiers = $ref->identifiers(true)->get()->makeHidden('pivot')->toArray();
        $ref->relFiles = $ref->files()->get()->makeHidden([
            'created_at',
            'updated_at',
            'ref_id',
            'phaidra_status',
            'phaidra_error',
            'tei',
            'readable',
            'esearch',
        ])->toArray();

        return $ref;
    }
}
