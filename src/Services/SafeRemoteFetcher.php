<?php
namespace Yarm\Yarm\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use RuntimeException;

/** Anonymous public HTTP(S) reads. No application cookies, credentials or proxy. */
class SafeRemoteFetcher
{
    public function __construct(private PublicUrlPolicy $policy) {}

    public function get(string $url, int $maxBytes = 1048576, bool $followRedirects = true): array { return $this->fetch('GET', $url, $maxBytes, $followRedirects); }
    public function head(string $url): array { return $this->fetch('HEAD', $url, 0); }

    private function fetch(string $method, string $url, int $maxBytes, bool $followRedirects = true): array
    {
        if ($maxBytes < 0 || $maxBytes > 64 * 1024 * 1024) { throw new RuntimeException('Invalid remote response limit.'); }
        $deadline = microtime(true) + 15;
        for ($hop = 0; $hop <= 5; $hop++) {
            // Resolve and validate on every hop, including redirects to the same host.
            $target = $this->policy->resolve($url);
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) { throw new RuntimeException('Remote request timed out.'); }
            $response = $this->send($method, $target, $maxBytes, $remaining);
            if (!$followRedirects || !in_array($response['status'], [301,302,303,307,308], true)) { return $response; }
            $location = $response['headers']['location'] ?? null;
            if ($hop === 5 || !is_string($location) || $location === '') { throw new RuntimeException('Invalid or excessive remote redirects.'); }
            $url = (string) UriResolver::resolve(new Uri($target['url']), new Uri($location));
            if (str_starts_with($target['url'], 'https:') && !str_starts_with(strtolower($url), 'https:')) {
                throw new RuntimeException('Remote redirect downgraded HTTPS.');
            }
        }
        throw new RuntimeException('Remote redirect limit exceeded.');
    }

    protected function send(string $method, array $target, int $maxBytes, float $timeout): array
    {
        if (!extension_loaded('curl')) { throw new RuntimeException('Safe remote reads require cURL.'); }
        $handle = curl_init($target['url']); $body = ''; $headers = []; $headerBytes = 0; $rejected = false;
        $ip = str_contains($target['ip'], ':') ? '['.$target['ip'].']' : $target['ip'];
        try {
            $options = [
                CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*', CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_RESOLVE => [$target['host'].':'.$target['port'].':'.$ip],
                CURLOPT_CONNECTTIMEOUT_MS => min(5000, (int) ceil($timeout * 1000)),
                CURLOPT_TIMEOUT_MS => (int) ceil($timeout * 1000), CURLOPT_NOSIGNAL => true,
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => ['Accept: */*', 'Accept-Encoding: identity'],
                CURLOPT_USERAGENT => 'YARM-SafeRemote/1', CURLOPT_NOBODY => $method === 'HEAD',
                CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$headers, &$headerBytes, &$rejected, $maxBytes, $method) {
                    $headerBytes += strlen($line);
                    if ($headerBytes > 32768) { $rejected = true; return 0; }
                    if (preg_match('~^HTTP/\S+ \d{3}~', $line)) { $headers = []; }
                    elseif (str_contains($line, ':')) {
                        [$key, $value] = explode(':', $line, 2); $key = strtolower(trim($key)); $value = trim($value);
                        if (isset($headers[$key]) && in_array($key, ['location','content-length'], true) && $headers[$key] !== $value) { $rejected = true; return 0; }
                        $headers[$key] = $value;
                        if ($method !== 'HEAD' && $key === 'content-length' && (!ctype_digit($value) || (float) $value > $maxBytes)) { $rejected = true; return 0; }
                        if ($key === 'content-encoding' && strtolower($value) !== 'identity') { $rejected = true; return 0; }
                    }
                    return strlen($line);
                },
                CURLOPT_WRITEFUNCTION => function ($curl, $chunk) use (&$body, &$rejected, $maxBytes) {
                    if (strlen($body) + strlen($chunk) > $maxBytes) { $rejected = true; return 0; }
                    $body .= $chunk; return strlen($chunk);
                },
            ];
            if (filter_var(trim($target['host'], '[]'), FILTER_VALIDATE_IP)) { unset($options[CURLOPT_RESOLVE]); }
            if (!curl_setopt_array($handle, $options)) { throw new RuntimeException('Cannot configure safe remote transport.'); }
            $ok = curl_exec($handle);
            if ($ok === false || $rejected) { throw new RuntimeException('Remote request failed or exceeded its limits.'); }
            if (inet_pton((string) curl_getinfo($handle, CURLINFO_PRIMARY_IP)) !== inet_pton($target['ip'])) { throw new RuntimeException('Remote address changed.'); }
            return ['status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE), 'headers' => $headers, 'body' => $body];
        } finally { curl_close($handle); }
    }
}
