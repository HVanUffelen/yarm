<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Models\Name;

/** Installation-owned, source-record-scoped decisions; never automatic merges. */
class ImportEditorialReview
{
    private function decision(string $source, string $record): array
    {
        $config = (array) config('yarm-import-reviews', []);
        if (($config['database'] ?? null) !== DB::connection()->getDatabaseName()) return [];
        $profile = app(ImportProfileService::class)->profileForSource($source);
        foreach ([$profile['key'], ...($profile['legacy_keys'] ?? [])] as $key) {
            if (isset($config['records'][$key][$record])) {
                return (array) $config['records'][$key][$record];
            }
        }
        return [];
    }

    public function person(Collection $candidates, string $surname, ?string $firstName, array $identifiers, string $source, string $record): ?array
    {
        foreach ($this->decision($source, $record)['people'] ?? [] as $review) {
            if (($review['surname'] ?? null) !== $surname || ($review['first_name'] ?? null) !== $firstName
                || ($review['identifiers'] ?? []) != $identifiers || empty($review['reason'])) continue;
            $actual = $candidates->map(fn (Name $name) => array_intersect_key($name->getAttributes(),
                array_flip(['id','name','first_name','GND_id','VIAF_id'])))->sortBy('id')->values()->all();
            $expected = collect($review['candidates'] ?? [])->sortBy('id')->values()->all();
            if ($actual != $expected) continue;
            $person = $candidates->firstWhere('id', $review['selected_id'] ?? 0);
            if ($person) return ['person'=>$person, 'evidence'=>'Editorial person match for '.$record.': local person '.$person->id.'. '.$review['reason']];
        }
        return null;
    }

    public function translation(array $data, string $source): ?array
    {
        $review = $this->decision($source, (string) ($data['marc_record_identifier'] ?? ''))['translation'] ?? null;
        if (!is_array($review) || empty($review['reason'])) return null;
        foreach ($review['expected'] ?? [] as $key=>$value) if (($data[$key] ?? null) !== $value) return null;
        if (empty($review['expected'])) return null;
        return ['accepted'=>true, 'confidence'=>1.0, 'language_source'=>$review['language_source'] ?? null,
            'language_target'=>$review['language_target'] ?? null, 'evidence'=>$review['reason']];
    }
}
