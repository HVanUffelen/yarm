<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Yarm\Yarm\Models\File;

/** Optional packages own their form fields; Core owns only the save boundary. */
class FileFormPersistenceService
{
    public function __construct(private ExtensionRegistry $extensions) {}

    public function save(File $file, Request $request, int $index): bool
    {
        return $file->getConnection()->transaction(function () use ($file, $request, $index) {
            $this->extensions->dispatch('file.form.saving', $file, $request, $index);
            $saved = $file->save();
            if ($saved) { $this->extensions->dispatch('file.form.saved', $file, $request, $index); }
            return $saved;
        });
    }

    /** API and import inputs are interpreted only by their owning extensions. */
    public function saveInput(File $file, Request $request, string $context): bool
    {
        return $file->getConnection()->transaction(function () use ($file, $request, $context) {
            $creating = !$file->exists;
            $this->extensions->dispatch('file.input.saving', $file, $request, $context);
            $saved = $file->save();
            if ($saved) { $this->extensions->dispatch('file.input.saved', $file, $request, $context, $creating); }
            return $saved;
        });
    }
}
