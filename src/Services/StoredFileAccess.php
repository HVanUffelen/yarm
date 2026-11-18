<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Yarm\Yarm\Models\File;

class StoredFileAccess
{
    public function validatePath(Request $request, string $field): string
    {
        return $request->validate([
            $field => ['bail', 'required', 'string', 'max:4096', function ($attribute, $value, $fail): void {
                // Validate before Flysystem normalizes paths relative to the disk.
                if (str_starts_with($value, '/') || str_contains($value, '\\')
                    || preg_match('/\p{C}/u', $value) !== 0
                    || preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $value)
                    || array_intersect(explode('/', $value), ['', '.', '..'])) {
                    $fail(__('Invalid download path.'));
                }
            }],
        ])[$field];
    }

    public function scopeRecords($query, Request $request)
    {
        $query = app(ApiRecordAccess::class)->scope($query);
        $restriction = $request->hasSession() ? trim((string) $request->session()->get('restrict2usergroups', '')) : '';
        if ($restriction !== '') {
            $groups = array_map('trim', explode(',', $restriction));
            // A malformed nonempty restriction must not broaden access.
            if (array_filter($groups, static fn ($id) => !ctype_digit($id) || (int) $id < 1)) {
                return $query->whereRaw('1 = 0');
            }
            $query->whereHas('groups', static fn ($q) => $q->whereIn('groups.id', $groups));
        }
        return $query;
    }

    public function files(string $path, Request $request)
    {
        return File::query()->where('name', $path)->whereHas('ref', function ($query) use ($request) {
            $this->scopeRecords($query, $request);
        });
    }

    public function allowsDownload(string $path, Request $request): bool
    {
        return $this->files($path, $request)->get()->contains(fn ($file) =>
            !$request->user()?->isWebsite() || File::isDownloadableByWebsite($file));
    }
}
