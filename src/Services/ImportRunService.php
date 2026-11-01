<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;
use Yarm\Yarm\Models\ImportRun;

class ImportRunService
{
    public function create(string $type, array $attributes): ImportRun
    {
        return ImportRun::create(array_merge([
            'type' => $type,
            'user_id' => Auth::id(),
            'status' => 'queued',
            'total' => 0,
            'processed' => 0,
            'imported' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
        ], $attributes));
    }

    public function recent(string $type, int $limit = 10)
    {
        if (!Auth::check()) {
            return collect();
        }

        try {
            if (!Schema::hasTable((new ImportRun())->getTable())) {
                return collect();
            }

            $query = ImportRun::query()
                // History needs summaries, not a copy of every uploaded source file.
                ->select(['id', 'status', 'total', 'processed', 'imported', 'updated', 'skipped', 'failed'])
                ->selectRaw("CASE WHEN error IS NOT NULL AND error <> '' AND error <> '0' THEN 1 ELSE NULL END AS error")
                ->where('type', $type)
                ->orderByDesc('id')
                ->limit($limit);

            if (!Auth::user()->can('admin')) {
                $query->where('user_id', Auth::id());
            }

            return $query->get();
        } catch (Throwable) {
            return collect();
        }
    }

    public function backgroundImportsAvailable(): bool
    {
        try {
            if (!config('yarm.background_imports', false)) {
                return false;
            }

            $queueConnection = (string) config('queue.default', 'sync');
            if ($queueConnection === 'sync') {
                return false;
            }

            if (!Schema::hasTable((new ImportRun())->getTable())) {
                return false;
            }

            if ($queueConnection === 'database' && !Schema::hasTable('jobs')) {
                return false;
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function authorize(ImportRun $importRun): void
    {
        $user = Auth::user();
        if ($user === null) {
            abort(403);
        }

        if ((int) $importRun->user_id === (int) $user->id || $user->can('admin')) {
            return;
        }

        abort(403);
    }

    public function downloadSkippedResponse(ImportRun $importRun)
    {
        $this->authorize($importRun);

        $records = trim((string) $importRun->skipped_records);
        if ($records === '') {
            abort(404);
        }

        $format = strtolower((string) ($importRun->skipped_records_format ?: 'txt'));
        $extension = match ($format) {
            'bibtex' => 'bib',
            'mods xml', 'mods' => 'xml',
            'marc' => 'xml',
            'ris' => 'ris',
            'isi' => 'isi',
            'endnote' => 'enw',
            default => 'txt',
        };

        return response($records . PHP_EOL, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="import-' . $importRun->id . '-not-imported.' . $extension . '"',
        ]);
    }
}
