<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Ref;

class ApiRefShowService
{
    public function loadRefForShow($id, array $excludedFields)
    {
        $ref = Ref::find($id);
        return $ref === null ? null : app(ImportNoteService::class)
            ->prepareForExport($ref)->makeHidden($excludedFields);
    }

    public function loadRefForMods($fileId)
    {
        $file = File::find($fileId);
        if ($file === null) {
            return null;
        }

        return Ref::find($file->ref_id);
    }
}
