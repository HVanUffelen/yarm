<?php

namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Http\Controllers\ReadableParserController;
use Yarm\Yarm\Models\File as YarmFile;

class RecheckPdfReadableCommand extends Command
{
    protected $signature = 'yarm:pdf-readable:recheck
        {--apply : Persist changed readable flags}
        {--file-id= : Recheck only one files.id}
        {--ref-id= : Recheck PDFs for one refs.id}
        {--limit=0 : Maximum number of candidate rows to inspect; 0 means no limit}
        {--chunk=100 : Number of rows to process per database chunk}
        {--include-readable : Also recheck rows already marked readable=yes}
        {--include-nr : Also recheck files whose comment contains (NR)}';

    protected $description = 'Recheck stored PDF readable flags with the current PDF text extraction workflow';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $limit = max(0, (int) $this->option('limit'));
        $chunkSize = max(1, (int) $this->option('chunk'));
        $includeReadable = (bool) $this->option('include-readable');
        $includeNr = (bool) $this->option('include-nr');
        $fileId = $this->option('file-id');
        $refId = $this->option('ref-id');

        $query = YarmFile::query()
            ->where('name', 'like', '%.pdf')
            ->orderBy('id');

        if (!$includeReadable) {
            $query->where(function ($query): void {
                $query->whereNull('readable')
                    ->orWhere('readable', '!=', 'yes');
            });
        }

        if ($fileId !== null && $fileId !== '') {
            $query->where('id', (int) $fileId);
        }

        if ($refId !== null && $refId !== '') {
            $query->where('ref_id', (int) $refId);
        }

        $stats = [
            'checked' => 0,
            'missing' => 0,
            'skipped_nr' => 0,
            'readable_yes' => 0,
            'readable_no' => 0,
            'changed' => 0,
            'updated' => 0,
        ];

        $this->line($apply ? 'Mode: apply' : 'Mode: dry-run');

        $stop = false;
        $query->chunkById($chunkSize, function ($files) use (
            $apply,
            $includeNr,
            $limit,
            &$stats,
            &$stop
        ): bool {
            foreach ($files as $file) {
                if ($limit > 0 && $stats['checked'] >= $limit) {
                    $stop = true;
                    return false;
                }

                $stats['checked']++;

                if (!$includeNr && stripos((string) $file->comment, '(NR)') !== false) {
                    $stats['skipped_nr']++;
                    $this->line("skipped_nr file_id={$file->id} ref_id={$file->ref_id} name={$file->name}");
                    continue;
                }

                $relative = FileController::getUploadsPath($file->name);
                $exists = FileController::uploadsStorage()->exists($relative);

                if (!$exists) {
                    $stats['missing']++;
                    $this->warn("missing file_id={$file->id} ref_id={$file->ref_id} old={$file->readable} name={$file->name}");
                    continue;
                }

                $absolute = FileController::getUploadsStoragePath($file->name);
                $text = ReadableParserController::checkIfPDFIsReadable($absolute);
                $newReadable = trim((string) $text) !== '' ? 'yes' : 'no';

                if ($newReadable === 'yes') {
                    $stats['readable_yes']++;
                } else {
                    $stats['readable_no']++;
                }

                if ((string) $file->readable !== $newReadable) {
                    $stats['changed']++;
                }

                $this->line(
                    "file_id={$file->id} ref_id={$file->ref_id} old={$file->readable} new={$newReadable}"
                    . ' text_len=' . strlen((string) $text)
                    . " name={$file->name}"
                );

                if ($apply && (string) $file->readable !== $newReadable) {
                    $file->readable = $newReadable;
                    $file->save();
                    $stats['updated']++;
                }
            }

            return !$stop;
        });

        $this->newLine();
        $this->info('Summary');
        foreach ($stats as $key => $value) {
            $this->line("{$key}={$value}");
        }

        if (!$apply) {
            $this->comment('Dry-run only. Re-run with --apply to persist changed readable flags.');
        }

        return self::SUCCESS;
    }
}
