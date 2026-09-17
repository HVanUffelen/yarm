<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    //change primaryKey from $serial to $id
    //protected $primaryKey='file_id';

    protected $attributes = [
        'license_id' => '1',
        'name' => '- Chooses File -',
        'readable' => 'unchecked',
    ];

    //public $timestamps = false;

    //ToDo change this static function use ::find($id)

    static function getFiles($id)
    {
        $data = File::where('ref_id', $id)->get();
        return $data;
    }

    public static function getWebsiteVisibleFiles($id)
    {
        return self::getFiles($id)->filter(fn ($file) => self::isVisibleToWebsite($file))->values();
    }

    public function ref()
    {
        return $this->belongsTo(Ref::class, 'ref_id');
    }

    public static function isVisibleToWebsite($file): bool
    {
        if ((int) ($file->license_id ?? 1) === 1) {
            return false;
        }

        if (self::isIConTxtInfoFile($file)) {
            // iConTxtInfo is published through its filtered HTML view. Exposing the
            // generated files here would bypass the full-text and overview filters.
            return false;
        }

        if (self::isIConTxtFile($file)) {
            return (bool) config('icontxt.website_show_icontxt_files', true)
                || self::isWithinWebsitePublicationYear($file);
        }

        return true;
    }

    public static function isCoverFile($file): bool
    {
        return str_contains(strtolower((string) ($file->comment ?? '')), 'cover');
    }

    public static function isDownloadableByWebsite($file): bool
    {
        return self::isVisibleToWebsite($file) && !self::isCoverFile($file);
    }

    public static function isIConTxtFile($file): bool
    {
        $name = (string) ($file->name ?? '');
        $comment = (string) ($file->comment ?? '');

        return str_contains($name, '_iConTxt_')
            || str_starts_with($name, 'iConTxt/')
            || str_contains($comment, 'iConTxt-file (')
            || self::isIConTxtInfoFile($file);
    }

    public static function isIConTxtInfoFile($file): bool
    {
        $name = (string) ($file->name ?? '');
        $comment = (string) ($file->comment ?? '');

        return str_contains($name, 'iConTxtInfo_')
            || str_contains($comment, 'iConTxtInfo-file');
    }

    private static function isWithinWebsitePublicationYear($file): bool
    {
        $ref = method_exists($file, 'relationLoaded') && $file->relationLoaded('ref')
            ? $file->ref
            : \Yarm\Yarm\Models\Ref::find($file->ref_id ?? null);

        if (!$ref) {
            return false;
        }

        if (preg_match('/\b(1[5-9]\d{2}|20\d{2})\b/', (string) ($ref->year ?? ''), $matches) !== 1) {
            return false;
        }

        return (int) $matches[1] <= (int) config('icontxt.website_info_max_publication_year', 1950);
    }

    static function getFileData4ES($retryNotFound = false)
    {
        $fileData = File::select('files.id as fileId', 'files.name', 'files.comment', 'files.esearch', 'refs.id as refId', 'refs.title', 'refs.year', 'refs.primarytxt')
            ->leftJoin('refs', 'files.ref_id', '=', 'refs.id');
        $fileData->where(function ($query) use ($retryNotFound) {
            $query->where(function ($query) use ($retryNotFound) {
                //$query->where('refs.year','>','1500');
                if ($retryNotFound) {
                    $query->where('files.esearch', 'like', '%file not f%');
                } else {
                    $query->where('files.esearch', 'not like', '%error%');
                    $query->where('files.esearch', '!=', 'yes');
                    $query->where('files.esearch', 'not like', '%file not f%');
                }
                $query->where('files.comment', 'not like', '%TIFF%');
                $query->where('files.comment', 'not like', '%TIF-%');
                $query->where('files.name', 'not like', '%jpg%');
                $query->where('files.name', 'not like', '%png%');
                $query->where('files.name', 'not like', '%tiff%');
                $query->where('files.name', 'not like', '%jfif%');

                //$query->where('refs.keywords','like','%secondary%');
            })->Where(function ($query) {
                $query->orWhere('name', 'like', '%pdf%');
                $query->orWhere('name', 'like', '%xml%');
                $query->orWhere('name', 'like', '%txt%');
                $query->orWhere('name', 'like', '%doc%');
                $query->orWhere('name', 'like', '%docx%');
                $query->orWhere('name', 'like', '%zip%');

            });
        });
        //dd($fileData->toSql());
        $fileData = $fileData->take(3000)->get();
        return $fileData;
    }

}
