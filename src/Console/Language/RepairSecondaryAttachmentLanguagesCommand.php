<?php

namespace Yarm\Yarm\Console\Language;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Yarm\Elasticsearch\Services\ElasticsearchGateway;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Support\ElasticsearchSupport;
use Yarm\Yarm\Support\Locale;

class RepairSecondaryAttachmentLanguagesCommand extends Command
{
    protected $signature = 'yarm:repair-secondary-attachment-languages
                            {--apply : Write repairs; without this the command only reports}
                            {--limit=0 : Maximum number of refs to inspect, 0 means no limit}
                            {--ref-id-from=0 : Only inspect refs with id greater than this value}
                            {--csv= : CSV report path; defaults to storage/logs/iConTxtInfoLanguageReports}
                            {--pdf-only : Only inspect PDF attachments}
                            {--txt-only : Only inspect TXT attachments}
                            {--min-content-length=0 : Ignore ES attachment language hits below this content length, 0 means no minimum}
                            {--only-missing : Only inspect refs with missing source or target language}
                            {--trust-es : Set source and target languages to ES attachment language even when existing values differ}
                            {--keep-czech-target-over-slovak-es : Treat target Czech/id 17 with ES Slovak/id 58 as not mismatched}';

    protected $description = 'Compare and repair secondary ref languages using ES language from non-iConTxtInfo txt/pdf attachments';

    public function handle(): int
    {
        if (!ElasticsearchSupport::isAvailable() || !class_exists('Yarm\\Elasticsearch\\Services\\ElasticsearchGateway')) {
            $this->warn('Elasticsearch is not available or the configured index is missing. Skipping secondary attachment language repair.');
            return self::SUCCESS;
        }

        $gateway = app('Yarm\\Elasticsearch\\Services\\ElasticsearchGateway');
        $apply = (bool) $this->option('apply');
        $limit = max(0, (int) $this->option('limit'));
        $refIdFrom = max(0, (int) $this->option('ref-id-from'));
        $pdfOnly = (bool) $this->option('pdf-only');
        $txtOnly = (bool) $this->option('txt-only');
        $minContentLength = max(0, (int) $this->option('min-content-length'));
        $onlyMissing = (bool) $this->option('only-missing');
        $trustEs = (bool) $this->option('trust-es');
        $keepCzechTargetOverSlovakEs = (bool) $this->option('keep-czech-target-over-slovak-es');
        $csvPath = $this->resolveCsvPath((string) $this->option('csv'));
        $index = config('elasticsearch.default_index', env('ELASTICSEARCH_INDEX', 'refs'));
        $czechLanguageId = $this->languageIdByName('Czech');
        $slovakLanguageId = $this->languageIdByName('Slovak');

        if ($pdfOnly && $txtOnly) {
            $this->error('Use either --pdf-only or --txt-only, not both.');
            return self::INVALID;
        }

        $attachmentType = $pdfOnly ? 'pdf' : ($txtOnly ? 'txt' : null);
        $refs = $this->candidateRefs($limit, $refIdFrom, $onlyMissing, $attachmentType);
        $this->writeCsvHeader($csvPath);

        $stats = [
            'inspected' => 0,
            'no_attachment_file' => 0,
            'es_missing' => 0,
            'es_unmapped' => 0,
            'conflicting_attachment_languages' => 0,
            'target_mismatch' => 0,
            'source_mismatch' => 0,
            'would_repair' => 0,
            'repaired' => 0,
            'unchanged' => 0,
        ];

        foreach ($refs as $ref) {
            $stats['inspected']++;

            $files = $this->attachmentFiles((int) $ref->id, $attachmentType);
            if ($files === []) {
                $stats['no_attachment_file']++;
                continue;
            }

            $languageResult = $this->detectAttachmentLanguage($gateway, $index, $files, $minContentLength);
            if (($languageResult['status'] ?? '') === 'missing') {
                $stats['es_missing']++;
                continue;
            }

            if (($languageResult['status'] ?? '') === 'unmapped') {
                $stats['es_unmapped']++;
                $this->appendCsv($csvPath, $ref, $languageResult, 'es_language_unmapped', false, $apply);
                continue;
            }

            if (($languageResult['status'] ?? '') === 'conflict') {
                $stats['conflicting_attachment_languages']++;
                $this->appendCsv($csvPath, $ref, $languageResult, 'conflicting_attachment_languages', false, $apply);
                continue;
            }

            $esLanguageId = $languageResult['language_id'] ?? null;
            if (!is_int($esLanguageId)) {
                $stats['es_missing']++;
                continue;
            }

            $sourceId = $this->nullableLanguageId($ref->language_source_id);
            $targetId = $this->nullableLanguageId($ref->language_target_id);
            $targetMismatch = $targetId !== null && $targetId !== $esLanguageId;
            if ($targetMismatch && $keepCzechTargetOverSlovakEs && $this->isCzechTargetOverSlovakEs($targetId, $esLanguageId, $czechLanguageId, $slovakLanguageId)) {
                $targetMismatch = false;
            }
            $sourceMismatch = $sourceId !== null && $sourceId !== $esLanguageId;

            if ($targetMismatch) {
                $stats['target_mismatch']++;
            }

            if ($sourceMismatch) {
                $stats['source_mismatch']++;
            }

            $canRepair = $trustEs
                ? ($sourceId !== $esLanguageId || $targetId !== $esLanguageId)
                : (!$targetMismatch && !$sourceMismatch && ($sourceId === null || $targetId === null));

            if ($canRepair) {
                $stats['would_repair']++;
            } elseif (!$sourceMismatch && !$targetMismatch) {
                $stats['unchanged']++;
            }

            if ($apply && $canRepair) {
                DB::table('refs')
                    ->where('id', $ref->id)
                    ->update([
                        'language_source_id' => $esLanguageId,
                        'language_target_id' => ($keepCzechTargetOverSlovakEs && $this->isCzechTargetOverSlovakEs($targetId, $esLanguageId, $czechLanguageId, $slovakLanguageId))
                            ? $czechLanguageId
                            : $esLanguageId,
                        'updated_at' => now(),
                    ]);
                $stats['repaired']++;
            }

            if ($targetMismatch) {
                $this->appendCsv($csvPath, $ref, $languageResult, 'target_mismatch', $canRepair, $apply);
            }
        }

        $this->line('Inspected refs: ' . $stats['inspected']);
        $attachmentLabel = $attachmentType === null ? 'txt/pdf' : $attachmentType;
        $this->line('No ' . $attachmentLabel . ' attachment file: ' . $stats['no_attachment_file']);
        $this->line('ES language missing: ' . $stats['es_missing']);
        $this->line('ES language unmapped: ' . $stats['es_unmapped']);
        $this->line('Conflicting attachment languages: ' . $stats['conflicting_attachment_languages']);
        $this->line('Target mismatches exported: ' . $stats['target_mismatch']);
        $this->line('Source mismatches before repair: ' . $stats['source_mismatch']);
        if ($trustEs) {
            $this->line('Trust ES mode: source mismatches are included in the repair count.');
        }
        $this->line(($apply ? 'Repaired' : 'Would repair') . ': ' . ($apply ? $stats['repaired'] : $stats['would_repair']));
        $this->line('Report: ' . $csvPath);

        return self::SUCCESS;
    }

    private function candidateRefs(int $limit, int $refIdFrom, bool $onlyMissing, ?string $attachmentType)
    {
        $query = Ref::query()
            ->select('refs.id', 'refs.title', 'refs.language_source_id', 'refs.language_target_id')
            ->where('refs.primarytxt', '!=', 'true')
            ->where('refs.id', '>', $refIdFrom)
            ->whereExists(function ($existsQuery) use ($attachmentType) {
                $existsQuery->selectRaw('1')
                    ->from('files')
                    ->whereColumn('files.ref_id', 'refs.id')
                    ->where('files.comment', 'not like', '%iConTxtInfo-file%')
                    ->where(function ($fileQuery) use ($attachmentType) {
                        $this->applyAttachmentTypeFilter($fileQuery, 'files.name', $attachmentType);
                    });
            })
            ->orderBy('refs.id', 'asc');

        if ($onlyMissing) {
            $query->where(function ($missingQuery) {
                $missingQuery->whereNull('refs.language_source_id')
                    ->orWhere('refs.language_source_id', 0)
                    ->orWhereNull('refs.language_target_id')
                    ->orWhere('refs.language_target_id', 0);
            });
        }

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }

    private function attachmentFiles(int $refId, ?string $attachmentType): array
    {
        return File::query()
            ->select('id', 'name', 'comment')
            ->where('ref_id', $refId)
            ->where('comment', 'not like', '%iConTxtInfo-file%')
            ->where(function ($query) use ($attachmentType) {
                $this->applyAttachmentTypeFilter($query, 'name', $attachmentType);
            })
            ->orderByRaw("CASE WHEN name LIKE '%.pdf' THEN 1 WHEN name LIKE '%.txt' THEN 2 ELSE 9 END")
            ->orderBy('id', 'asc')
            ->get()
            ->all();
    }

    private function detectAttachmentLanguage(ElasticsearchGateway $gateway, string $index, array $files, int $minContentLength): array
    {
        $docIds = array_map(static fn($file) => 'FileId_' . $file->id, $files);
        $docIdToFile = [];
        foreach ($files as $file) {
            $docIdToFile['FileId_' . $file->id] = $file;
        }

        try {
            $result = $gateway->search([
                'index' => $index,
                '_source_includes' => ['attachment.language', 'attachment.content_length'],
                'body' => [
                    'size' => count($docIds),
                    'query' => ['ids' => ['values' => $docIds]],
                ],
            ]);
        } catch (\Throwable) {
            return ['status' => 'missing'];
        }

        $hits = [];
        foreach (($result['hits']['hits'] ?? []) as $hit) {
            $docId = (string) ($hit['_id'] ?? '');
            $file = $docIdToFile[$docId] ?? null;
            $code = strtolower(trim((string) data_get($hit, '_source.attachment.language', '')));
            $contentLength = (int) data_get($hit, '_source.attachment.content_length', 0);

            if (!$file instanceof File || $code === '') {
                continue;
            }

            if ($minContentLength > 0 && $contentLength < $minContentLength) {
                continue;
            }

            $languageId = $this->languageIdByEsCode($code);
            if ($languageId === null) {
                return [
                    'status' => 'unmapped',
                    'language_code' => $code,
                    'file_id' => $file->id,
                    'file_name' => $file->name,
                ];
            }

            $hits[] = [
                'language_code' => $code,
                'language_id' => $languageId,
                'file_id' => $file->id,
                'file_name' => $file->name,
            ];
        }

        if ($hits === []) {
            return ['status' => 'missing'];
        }

        $languageIds = array_values(array_unique(array_column($hits, 'language_id')));
        if (count($languageIds) > 1) {
            return [
                'status' => 'conflict',
                'language_code' => implode('|', array_values(array_unique(array_column($hits, 'language_code')))),
                'language_id' => implode('|', $languageIds),
                'file_id' => implode('|', array_column($hits, 'file_id')),
                'file_name' => implode('|', array_column($hits, 'file_name')),
            ];
        }

        return ['status' => 'ok'] + $hits[0];
    }

    private function applyAttachmentTypeFilter($query, string $column, ?string $attachmentType): void
    {
        if ($attachmentType === 'pdf') {
            $query->where($column, 'like', '%.pdf');
            return;
        }

        if ($attachmentType === 'txt') {
            $query->where($column, 'like', '%.txt');
            return;
        }

        $query->where(function ($subQuery) use ($column) {
            $subQuery->where($column, 'like', '%.pdf')
                ->orWhere($column, 'like', '%.txt');
        });
    }

    private function nullableLanguageId($value): ?int
    {
        $id = (int) $value;

        return $id > 0 ? $id : null;
    }

    private function languageIdByEsCode(string $code): ?int
    {
        $languageName = Locale::languageNameFromCode($code);
        if ($languageName === null) {
            return null;
        }

        return $this->languageIdByName($languageName);
    }

    private function languageIdByName(string $name): ?int
    {
        $languageId = Language::query()
            ->where('name', $name)
            ->value('id');

        return is_numeric($languageId) ? (int) $languageId : null;
    }

    private function isCzechTargetOverSlovakEs(?int $targetId, int $esLanguageId, ?int $czechLanguageId, ?int $slovakLanguageId): bool
    {
        return $czechLanguageId !== null
            && $slovakLanguageId !== null
            && $targetId === $czechLanguageId
            && $esLanguageId === $slovakLanguageId;
    }

    private function resolveCsvPath(string $path): string
    {
        if ($path !== '') {
            return $path;
        }

        $directory = $this->writableReportDirectory();
        return $directory . DIRECTORY_SEPARATOR . 'secondary_attachment_language_repair_' . now()->format('Ymd_His') . '.csv';
    }

    private function writableReportDirectory(): string
    {
        $preferred = storage_path('logs/iConTxtInfoLanguageReports');
        if ($this->ensureWritableDirectory($preferred)) {
            return $preferred;
        }

        $fallback = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'iConTxtInfoLanguageReports';
        if ($this->ensureWritableDirectory($fallback)) {
            $this->warn('Report directory is not writable, using fallback: ' . $fallback);
            return $fallback;
        }

        return $preferred;
    }

    private function ensureWritableDirectory(string $directory): bool
    {
        if (!is_dir($directory) && !@mkdir($directory, 0777, true) && !is_dir($directory)) {
            return false;
        }

        if (!is_writable($directory)) {
            @chmod($directory, 0777);
        }

        return is_writable($directory);
    }

    private function writeCsvHeader(string $path): void
    {
        $directory = dirname($path);
        if (!$this->ensureWritableDirectory($directory)) {
            throw new \RuntimeException('CSV report directory is not writable: ' . $directory);
        }

        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to create CSV report at ' . $path);
        }

        fputcsv($handle, [
            'ref_id',
            'title',
            'file_id',
            'file_name',
            'old_language_source_id',
            'old_language_target_id',
            'es_language_code',
            'es_language_id',
            'status',
            'would_repair',
            'applied',
        ]);
        fclose($handle);
    }

    private function appendCsv(
        string $path,
        $ref,
        array $languageResult,
        string $status,
        bool $wouldRepair,
        bool $apply
    ): void {
        $handle = fopen($path, 'ab');
        if ($handle === false) {
            throw new \RuntimeException('Unable to append CSV report at ' . $path);
        }

        fputcsv($handle, [
            $ref->id ?? '',
            $ref->title ?? '',
            $languageResult['file_id'] ?? '',
            $languageResult['file_name'] ?? '',
            $ref->language_source_id ?? '',
            $ref->language_target_id ?? '',
            $languageResult['language_code'] ?? '',
            $languageResult['language_id'] ?? '',
            $status,
            $wouldRepair ? 'yes' : 'no',
            ($apply && $wouldRepair) ? 'yes' : 'no',
        ]);
        fclose($handle);
    }
}
