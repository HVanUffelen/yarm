<?php

namespace Yarm\Yarm\Models;

use Illuminate\Database\Eloquent\Model;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Services\ReferenceDataResolver;

class File extends Model
{
    //change primaryKey from $serial to $id
    //protected $primaryKey='file_id';

    protected $attributes = [
        'name' => '- Chooses File -',
        'readable' => 'unchecked',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        if (!$this->getAttribute('license_id')) {
            $this->setAttribute(
                'license_id',
                app(ReferenceDataResolver::class)->licenseId('All rights reserved')
            );
        }
    }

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
        if (self::isCoverFile($file)) {
            return false;
        }
        $restrictedLicenseId = app(ReferenceDataResolver::class)->licenseId('All rights reserved');
        if (empty($file->license_id)
            || ($restrictedLicenseId !== null && (int) $file->license_id === $restrictedLicenseId)) {
            return false;
        }

        return (bool) app(ExtensionRegistry::class)->apply('file.website-visible', true, $file);
    }

    public static function isCoverFile($file): bool
    {
        return str_contains(strtolower((string) ($file->comment ?? '')), 'cover');
    }

    public function citationCoverUrl(): string
    {
        $user=auth()->user();
        $endpoint=(!$user || $user->isWebsite())?'thumbnail':'image';
        return '/'.strtolower(config('yarm.sys_name')).'/'.$endpoint.'?'.http_build_query(['filename'=>$this->name]);
    }

    public static function isPublicCoverAllowed($file, ?Ref $ref = null): bool
    {
        if (!self::isCoverFile($file) || str_contains(strtolower((string) ($file->comment ?? '')), 'covernf')) return false;
        $ref ??= $file->ref;
        if (!$ref || str_contains(strtolower((string) ($file->comment ?? '')), '[internal-only]')) return false;
        $minimumAge = config('yarm.public_cover_min_age_years');
        $year = trim((string) ($ref->year ?? ''));
        $ageAllowed = (is_int($minimumAge) || is_string($minimumAge))
            && preg_match('/^[1-9][0-9]{0,3}$/D', (string) $minimumAge) === 1
            && preg_match('/^[1-9][0-9]{3}$/D', $year) === 1
            && (int) $year <= (int) date('Y') - (int) $minimumAge;
        return (bool) app(ExtensionRegistry::class)->apply('file.public-cover-allowed', $ageAllowed, $file, $ref);
    }

    public static function isPublicCoverNoteAllowed($file): bool
    {
        // The age policy authorizes only resized thumbnails, never original note images.
        return self::isPublicCoverAllowed($file)
            && (bool) app(ExtensionRegistry::class)->apply('file.public-cover-allowed', false, $file, $file->ref);
    }

    public static function isDownloadableByWebsite($file): bool
    {
        return self::isVisibleToWebsite($file) && !self::isCoverFile($file);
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
