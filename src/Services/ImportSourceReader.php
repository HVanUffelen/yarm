<?php

namespace Yarm\Yarm\Services;

use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** Validate PHP uploads before any synchronous or background import reads them. */
class ImportSourceReader
{
    public function read(Request $request): ?string
    {
        $file = $request->file('file');
        if ($file === null) {
            return $request->input('records') !== null ? (string) $request->input('records') : null;
        }
        if (!$file instanceof UploadedFile) {
            throw ValidationException::withMessages(['file' => __('Select one import file.')]);
        }
        if (!$file->isValid()) {
            $message = match ($file->getError()) {
                UPLOAD_ERR_INI_SIZE => __('The import file exceeds the server upload_max_filesize limit. Ask the administrator to check upload_max_filesize and post_max_size.'),
                UPLOAD_ERR_FORM_SIZE => __('The import file exceeds the upload size allowed by the form.'),
                UPLOAD_ERR_PARTIAL => __('The import file was only partially uploaded. Please upload it again.'),
                UPLOAD_ERR_NO_TMP_DIR => __('The server upload temporary directory is missing. Ask the administrator to check the PHP upload configuration.'),
                UPLOAD_ERR_CANT_WRITE => __('The server could not write the uploaded file. Ask the administrator to check temporary-directory permissions and free disk space.'),
                UPLOAD_ERR_EXTENSION => __('A server PHP extension stopped the file upload. Ask the administrator to check the PHP logs.'),
                default => __('The import upload is unavailable. Please select the file and upload it again.'),
            };
            throw ValidationException::withMessages(['file' => $message]);
        }
        try {
            $text = $file->get();
        } catch (FileNotFoundException|\ErrorException $error) {
            throw ValidationException::withMessages(['file' => __('The uploaded import file is no longer readable. Please upload it again; if this repeats, ask the administrator to check temporary storage.')]);
        }
        if ($text === false) {
            throw ValidationException::withMessages(['file' => __('The uploaded import file could not be read. Please upload it again.')]);
        }
        return $text;
    }
}
