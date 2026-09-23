<?php

namespace Yarm\Yarm\Services\Language;

use Yarm\Yarm\Contracts\LanguageDetector;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Support\Locale;

class TitleLanguageReviewService
{
    public function __construct(private LanguageDetector $languageDetector)
    {
    }

    public function available(): bool
    {
        return $this->languageDetector->available();
    }

    public function inferTitles(array $titles): array
    {
        return array_map(static function (array $result): array {
            if (($result['status'] ?? '') !== 'ok') {
                $result['status'] = 'es_error';
            }

            return $result;
        }, $this->languageDetector->infer($titles));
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
