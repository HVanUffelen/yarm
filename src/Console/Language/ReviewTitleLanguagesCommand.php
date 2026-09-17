<?php

namespace Yarm\Yarm\Console\Language;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Services\Language\TitleLanguageReviewService;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Support\ElasticsearchSupport;

class ReviewTitleLanguagesCommand extends Command
{
    protected $signature = 'yarm:review-title-languages
                            {--apply-safe : Write only safe title-language candidates; without this the command only reports}
                            {--apply-safe-codes= : Comma-separated ES language codes to apply when using --apply-safe, for example nl,de}
                            {--source-library= : Restrict to refs whose source_library contains this value, for example BNTL}
                            {--limit=0 : Maximum number of refs to inspect, 0 means no limit}
                            {--ref-id-from=0 : Only inspect refs with id greater than this value}
                            {--csv= : CSV report path; defaults to storage/logs/iConTxtInfoLanguageReports}
                            {--min-length=12 : Minimum title length for a safe candidate}
                            {--min-probability=0.95 : Minimum ES prediction probability for a safe candidate}
                            {--min-gap=0.20 : Minimum probability gap between first and second ES class for a safe candidate}';

    protected $description = 'Review missing secondary ref languages using Elasticsearch lang_ident_model_1 on titles';

    public function handle(TitleLanguageReviewService $reviewService): int
    {
        if (!ElasticsearchSupport::isAvailable()) {
            $this->warn('Elasticsearch is not available or the configured index is missing. Skipping title language review.');
            return self::SUCCESS;
        }

        $applySafe = (bool) $this->option('apply-safe');
        $applySafeCodes = $this->parseApplySafeCodes((string) $this->option('apply-safe-codes'));
        $sourceLibrary = trim((string) $this->option('source-library'));
        $limit = max(0, (int) $this->option('limit'));
        $refIdFrom = max(0, (int) $this->option('ref-id-from'));
        $minLength = max(1, (int) $this->option('min-length'));
        $minProbability = max(0.0, min(1.0, (float) $this->option('min-probability')));
        $minGap = max(0.0, min(1.0, (float) $this->option('min-gap')));
        $csvPath = $this->resolveCsvPath((string) $this->option('csv'));

        $refs = $this->candidateRefs($limit, $refIdFrom, $sourceLibrary);
        $this->writeCsvHeader($csvPath);

        $stats = [
            'inspected' => 0,
            'safe_candidate' => 0,
            'manual_review' => 0,
            'short_title' => 0,
            'unmapped' => 0,
            'no_detection' => 0,
            'es_error' => 0,
            'would_apply' => 0,
            'applied' => 0,
        ];

        foreach ($refs->chunk(100) as $chunk) {
            $predictions = $reviewService->inferTitles($chunk->pluck('title')->all());

            foreach ($chunk->values() as $index => $ref) {
                $stats['inspected']++;

                $prediction = $predictions[$index] ?? ['status' => 'es_error'];
                $row = $this->evaluatePrediction($ref, $prediction, $minLength, $minProbability, $minGap, $reviewService);
                $status = $row['status'];
                $stats[$status] = ($stats[$status] ?? 0) + 1;

                $applyAllowed = $status === 'safe_candidate'
                    && ($applySafeCodes === [] || in_array($row['language_code'], $applySafeCodes, true));

                if ($applyAllowed) {
                    $stats['would_apply']++;
                }

                if ($applySafe && $applyAllowed) {
                    DB::table('refs')
                        ->where('id', $ref->id)
                        ->update([
                            'language_source_id' => $row['language_id'],
                            'language_target_id' => $row['language_id'],
                            'updated_at' => now(),
                        ]);
                    $stats['applied']++;
                    $row['applied'] = 'yes';
                }

                $this->appendCsv($csvPath, $ref, $row);
            }
        }

        $this->line('Inspected refs: ' . $stats['inspected']);
        $this->line('Safe candidates: ' . $stats['safe_candidate']);
        $this->line('Manual review: ' . $stats['manual_review']);
        $this->line('Short title: ' . $stats['short_title']);
        $this->line('Unmapped ES language: ' . $stats['unmapped']);
        $this->line('No detection: ' . $stats['no_detection']);
        $this->line('ES errors: ' . $stats['es_error']);
        if ($applySafeCodes !== []) {
            $this->line('Apply-safe codes: ' . implode(',', $applySafeCodes));
        }
        if ($sourceLibrary !== '') {
            $this->line('Source library filter: ' . $sourceLibrary);
        }
        $this->line(($applySafe ? 'Applied safe candidates' : 'Would apply safe candidates') . ': ' . ($applySafe ? $stats['applied'] : $stats['would_apply']));
        $this->line('Report: ' . $csvPath);

        return self::SUCCESS;
    }

    private function candidateRefs(int $limit, int $refIdFrom, string $sourceLibrary)
    {
        $query = Ref::query()
            ->select('id', 'title', 'language_source_id', 'language_target_id', 'source_library')
            ->where('primarytxt', '!=', 'true')
            ->where('id', '>', $refIdFrom)
            ->where(function ($missingQuery) {
                $missingQuery->whereNull('language_source_id')
                    ->orWhere('language_source_id', 0);
            })
            ->where(function ($missingQuery) {
                $missingQuery->whereNull('language_target_id')
                    ->orWhere('language_target_id', 0);
            })
            ->whereNotNull('source_library')
            ->whereRaw("TRIM(source_library) <> ''")
            ->whereNotNull('title')
            ->whereRaw("TRIM(title) <> ''")
            ->orderBy('id', 'asc');

        if ($sourceLibrary !== '') {
            $query->where('source_library', 'like', '%' . $sourceLibrary . '%');
        }

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }

    private function evaluatePrediction($ref, array $prediction, int $minLength, float $minProbability, float $minGap, TitleLanguageReviewService $reviewService): array
    {
        $title = trim((string) $ref->title);
        $code = strtolower((string) ($prediction['code'] ?? ''));
        $probability = (float) ($prediction['probability'] ?? 0.0);
        $secondProbability = (float) ($prediction['second_probability'] ?? 0.0);
        $gap = max(0.0, $probability - $secondProbability);
        $languageId = $code !== '' ? $reviewService->languageIdByEsCode($code) : null;
        $status = 'manual_review';

        if (($prediction['status'] ?? '') === 'es_error') {
            $status = 'es_error';
        } elseif ($code === '') {
            $status = 'no_detection';
        } elseif ($languageId === null) {
            $status = 'unmapped';
        } elseif (mb_strlen($title) < $minLength) {
            $status = 'short_title';
        } elseif ($probability >= $minProbability && $gap >= $minGap) {
            $status = 'safe_candidate';
        }

        return [
            'language_code' => $code,
            'language_id' => $languageId,
            'probability' => $probability,
            'second_code' => (string) ($prediction['second_code'] ?? ''),
            'second_probability' => $secondProbability,
            'probability_gap' => $gap,
            'status' => $status,
            'applied' => 'no',
        ];
    }

    private function resolveCsvPath(string $path): string
    {
        if ($path !== '') {
            return $path;
        }

        $directory = $this->writableReportDirectory();
        return $directory . DIRECTORY_SEPARATOR . 'title_language_review_' . now()->format('Ymd_His') . '.csv';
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
            'old_language_source_id',
            'old_language_target_id',
            'es_language_code',
            'es_language_id',
            'probability',
            'second_code',
            'second_probability',
            'probability_gap',
            'status',
            'applied',
        ]);
        fclose($handle);
    }

    private function appendCsv(string $path, $ref, array $row): void
    {
        $handle = fopen($path, 'ab');
        if ($handle === false) {
            throw new \RuntimeException('Unable to append CSV report at ' . $path);
        }

        fputcsv($handle, [
            $ref->id ?? '',
            $ref->title ?? '',
            $ref->language_source_id ?? '',
            $ref->language_target_id ?? '',
            $row['language_code'] ?? '',
            $row['language_id'] ?? '',
            $this->formatFloat((float) ($row['probability'] ?? 0.0)),
            $row['second_code'] ?? '',
            $this->formatFloat((float) ($row['second_probability'] ?? 0.0)),
            $this->formatFloat((float) ($row['probability_gap'] ?? 0.0)),
            $row['status'] ?? '',
            $row['applied'] ?? 'no',
        ]);
        fclose($handle);
    }

    private function formatFloat(float $value): string
    {
        return number_format($value, 6, '.', '');
    }

    private function parseApplySafeCodes(string $codes): array
    {
        if ($codes === '') {
            return [];
        }

        $parsed = array_values(array_unique(array_filter(array_map(
            static fn(string $code): string => strtolower(trim($code)),
            explode(',', $codes)
        ))));

        return $parsed;
    }
}
