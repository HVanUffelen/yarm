<?php

namespace Yarm\Yarm\Services;

use Illuminate\Contracts\Cache\Factory;
use Yarm\Yarm\Contracts\AuthorityRecordLookup;

/** Fixed-host person retrieval, independent of VIAF budgets and persistence. */
class GndPersonLookup implements AuthorityRecordLookup
{
    public function __construct(private SafeRemoteFetcher $fetcher, private Factory $cache) {}

    public function lookup(string $identifier, bool $refresh = false): array
    {
        $id = $this->identifier($identifier);
        if ($id === null) return $this->result('invalid_identifier', $identifier, null, null, null);
        $key = 'yarm:gnd-person:v1:'.$id;
        $store = $this->cache->store();
        try {
            $cached = $store->get($key);
            // Older negative cache entries rejected royal persons. Recheck only
            // those negatives; preserve successful cached records and budgets.
            if (!$refresh && is_array($cached)
                && (($cached['status']??null)!=='not_person' || ($cached['person_type_policy']??0)>=2)) {
                return $cached + ['retrieval'=>'cache'];
            }
        } catch (\Throwable) {
            // Retrieval can proceed even when the optional cache is unavailable.
        }
        $canonical = $id; $redirects = []; $visited = [];
        for ($hop = 0; $hop <= 3; $hop++) {
            if (isset($visited[$canonical])) return $this->result('invalid_response', $id, null, null, null, $redirects);
            $visited[$canonical] = true;
            $url = 'https://lobid.org/gnd/'.$canonical.'.json';
            $guard=config('yarm-gnd.throttle_enabled',true)?app(GndRequestThrottle::class):null;
            if ($guard && ($retry=$guard->reserve($canonical))) {
                return $this->result('deferred',$id,null,null,$url,$redirects)+['retry_at'=>$retry];
            }
            try {
                $response = $this->fetcher->get($url, 2 * 1024 * 1024, false);
            } catch (\Throwable) {
                return $this->result('unavailable', $id, null, null, $url, $redirects)+['retry_at'=>$guard?->observe($canonical,0)];
            }
            $status = $response['status'];
            $retry=$guard?->observe($canonical,$status,$response['headers']??[]);
            if (in_array($status, [301,302,303,307,308], true)) {
                $location = $response['headers']['location'] ?? '';
                if (str_starts_with($location, '/gnd/')) $location = 'https://lobid.org'.$location;
                if ($hop === 3 || !preg_match('~^https://lobid\.org/gnd/([0-9]+[0-9Xx-]*)\.json$~D', $location, $match)
                    || ($next = $this->identifier($match[1])) === null) {
                    return $this->result('invalid_response', $id, null, null, $url, $redirects);
                }
                $redirects[] = ['from'=>$canonical, 'to'=>$next];
                $canonical = $next;
                continue;
            }
            if (in_array($status, [404,410], true)) {
                return $this->remember($key, $this->result('not_found', $id, $canonical, null, $url, $redirects), 3600);
            }
            if ($status !== 200) return $this->result('unavailable', $id, null, null, $url, $redirects)+['retry_at'=>$retry];
            try { $data = json_decode($response['body'], true, 64, JSON_THROW_ON_ERROR); }
            catch (\Throwable) { return $this->result('invalid_response', $id, null, null, $url, $redirects); }
            if (!is_array($data) || ($data['gndIdentifier'] ?? null) !== $canonical
                || !in_array($data['id'] ?? '', ['https://d-nb.info/gnd/'.$canonical, 'http://d-nb.info/gnd/'.$canonical], true)) {
                return $this->result('invalid_response', $id, null, null, $url, $redirects);
            }
            if (!is_array($data['type'] ?? null)
                || !array_intersect(['DifferentiatedPerson','RoyalOrMemberOfARoyalHouse'], $data['type'])) {
                return $this->remember($key, $this->result('not_person', $id, $canonical, null, $url, $redirects)
                    + ['person_type_policy'=>2], 3600);
            }
            return $this->remember($key, $this->result('found', $id, $canonical, $data, $url, $redirects), 7 * 86400);
        }
        return $this->result('invalid_response', $id, null, null, null, $redirects);
    }

    private function identifier(string $value): ?string
    {
        return GndIdentifier::normalize($value);
    }

    private function result(string $status, string $requested, ?string $canonical, ?array $data, ?string $url, array $redirects = []): array
    {
        return ['status'=>$status, 'authority'=>'GND', 'requested_id'=>$requested,
            'canonical_id'=>$canonical, 'data'=>$data,
            'provenance'=>['provider'=>'lobid-gnd', 'source_url'=>$url,
                'retrieved_at'=>gmdate('c'), 'provider_modified'=>$data['dateOfLastChange'] ?? null,
                'sha256'=>$data === null ? null : hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)),
                'redirects'=>$redirects]];
    }

    private function remember(string $key, array $result, int $seconds): array
    {
        try { $this->cache->store()->put($key, $result, $seconds); } catch (\Throwable) {}
        return $result + ['retrieval'=>'api'];
    }
}
