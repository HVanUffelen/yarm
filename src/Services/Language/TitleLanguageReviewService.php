<?php

namespace Yarm\Yarm\Services\Language;

use Illuminate\Support\Facades\Http;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Support\Locale;

class TitleLanguageReviewService
{
    public function inferTitles(array $titles): array
    {
        $url = rtrim((string) config('elasticsearch.scheme', 'http') . '://' . config('elasticsearch.host', 'localhost') . ':' . config('elasticsearch.port', 9200), '/')
            . '/_ml/trained_models/lang_ident_model_1/_infer';

        try {
            $response = Http::withBasicAuth((string) config('elasticsearch.user'), (string) config('elasticsearch.pass'))
                ->timeout(60)
                ->post($url, [
                    'docs' => array_map(static fn($title) => ['text' => (string) $title], $titles),
                    'inference_config' => [
                        'classification' => [
                            'num_top_classes' => 2,
                        ],
                    ],
                ]);
        } catch (\Throwable) {
            return array_fill(0, count($titles), ['status' => 'es_error']);
        }

        if (!$response->successful()) {
            return array_fill(0, count($titles), ['status' => 'es_error']);
        }

        return array_map(function ($result) {
            $topClasses = data_get($result, 'top_classes', []);
            $topClasses = is_array($topClasses) ? $topClasses : [];
            $first = $topClasses[0] ?? [];
            $second = $topClasses[1] ?? [];

            return [
                'status' => 'ok',
                'code' => strtolower((string) (data_get($result, 'predicted_value') ?: data_get($first, 'class_name', ''))),
                'probability' => (float) (data_get($result, 'prediction_probability') ?: data_get($first, 'class_probability', 0.0)),
                'second_code' => strtolower((string) data_get($second, 'class_name', '')),
                'second_probability' => (float) data_get($second, 'class_probability', 0.0),
            ];
        }, data_get($response->json(), 'inference_results', []));
    }

    public function evaluateTitle(string $title, int $minLength = 12, float $minProbability = 0.95, float $minGap = 0.20): array
    {
        $prediction = $this->inferTitles([$title])[0] ?? ['status' => 'es_error'];
        $trimmedTitle = trim($title);
        $code = strtolower((string) ($prediction['code'] ?? ''));
        $probability = (float) ($prediction['probability'] ?? 0.0);
        $secondProbability = (float) ($prediction['second_probability'] ?? 0.0);
        $gap = max(0.0, $probability - $secondProbability);
        $languageId = $code !== '' ? $this->languageIdByEsCode($code) : null;
        $status = 'manual_review';

        if (($prediction['status'] ?? '') === 'es_error') {
            $status = 'es_error';
        } elseif ($code === '') {
            $status = 'no_detection';
        } elseif ($languageId === null) {
            $status = 'unmapped';
        } elseif (mb_strlen($trimmedTitle) < $minLength) {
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

    public function detectSafeLanguageIdFromTitle(string $title, int $minLength = 12, float $minProbability = 0.95, float $minGap = 0.20): ?int
    {
        $evaluation = $this->evaluateTitle($title, $minLength, $minProbability, $minGap);

        return $evaluation['status'] === 'safe_candidate'
            ? $evaluation['language_id']
            : null;
    }

    public function languageIdByEsCode(string $code): ?int
    {
        $languageName = Locale::languageNameFromCode($code);
        if ($languageName === null) {
            return null;
        }

        $languageId = Language::query()
            ->where('name', $languageName)
            ->value('id');

        return is_numeric($languageId) ? (int) $languageId : null;
    }
}
