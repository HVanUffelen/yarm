<?php

namespace Yarm\Yarm\Services;

/** HTML presentation only: never mutate stored or API/export source data. */
class BibliographicDisplayData
{
    public function escape(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value) && $key !== 'notes') {
                $data[$key] = e($value);
            } elseif (in_array($key, ['url', 'doi'], true) && is_array($value)) {
                $data[$key] = [];
                foreach ($value as $item) {
                    if (is_string($item) && ($key !== 'url' || $this->safeUrl($item) !== null)) {
                        $data[$key][] = e($item);
                    }
                }
            }
        }
        return $data;
    }

    public function splitList(string $escaped): array
    {
        // Split source separators, not the semicolons of HTML entities.
        $source = html_entity_decode($escaped, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return array_map(static fn ($part) => e($part), explode(';', $source));
    }

    /**
     * In a volume credited to editors, keep organizations also credited as
     * contributors out of the author position. Work on the citation copy only.
     */
    public function separateCorporateContributors(array &$data): void
    {
        if (!empty($data['author']) || empty($data['editor']) || empty($data['corporate'])
            || empty($data['contributor'])
            || !in_array($data['type'], ['Book Whole', 'Conference Volume'], true)) {
            return;
        }

        $corporate = array_map('trim', $this->splitList($data['corporate']));
        $contributors = array_map('trim', $this->splitList($data['contributor']));
        $separate = array_values(array_intersect($corporate, $contributors));
        if ($separate !== []) {
            $data['corporate'] = implode('; ', array_diff($corporate, $separate));
        }

    }

    public function safeUrl($value): ?string
    {
        if (!is_string($value) || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) {
            return null;
        }
        if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
            return $value;
        }
        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }
        $parts = parse_url($value);
        return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && !isset($parts['user']) && !isset($parts['pass']) ? $value : null;
    }
}
