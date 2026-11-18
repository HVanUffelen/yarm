<?php
namespace Yarm\Yarm\Services;

use RuntimeException;

class PublicUrlPolicy
{
    public function resolve(string $url): array
    {
        if (strlen($url) > 4096 || preg_match('/[\x00-\x20\x7f\\\\]/', $url) || preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f)/i', $url)) {
            throw new RuntimeException('Invalid remote URL.');
        }
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = rtrim(strtolower($parts['host'] ?? ''), '.');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            throw new RuntimeException('Unsupported remote URL.');
        }
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if ($port !== ($scheme === 'https' ? 443 : 80)) { throw new RuntimeException('Unsupported remote port.'); }
        $literal = trim($host, '[]');
        if (filter_var($literal, FILTER_VALIDATE_IP)) { $addresses = [$literal]; }
        else {
            if (preg_match('/^(?:0x[0-9a-f]+|[0-9]+)(?:\.(?:0x[0-9a-f]+|[0-9]+))*$/iD', $host)) { throw new RuntimeException('Noncanonical IP literal.'); }
            if (strlen($host) > 253 || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $host)) {
                throw new RuntimeException('Invalid remote hostname.');
            }
            $addresses = $this->addresses($host);
        }
        if (!$addresses) { throw new RuntimeException('Remote hostname has no usable address.'); }
        foreach ($addresses as $ip) {
            if (!$this->isPublic($ip)) { throw new RuntimeException('Remote destination is not a public address.'); }
        }
        $canonicalHost = str_contains($literal, ':') ? '['.$literal.']' : $host;
        return ['url' => $scheme.'://'.$canonicalHost.($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : ''),
            'host' => $canonicalHost, 'port' => $port, 'ip' => reset($addresses)];
    }

    protected function addresses(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        return array_values(array_unique(array_filter(array_map(fn ($record) => $record['ip'] ?? $record['ipv6'] ?? null, $records ?: []))));
    }

    public function isPublic(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { return false; }
        $packed = inet_pton($ip);
        $ranges = strlen($packed) === 4
            ? ['0.0.0.0/8','10.0.0.0/8','100.64.0.0/10','127.0.0.0/8','169.254.0.0/16','172.16.0.0/12',
                '192.0.0.0/24','192.0.2.0/24','192.88.99.0/24','192.168.0.0/16','198.18.0.0/15','198.51.100.0/24','203.0.113.0/24','224.0.0.0/4','240.0.0.0/4']
            : ['2001::/23','2001:db8::/32','2002::/16','3fff::/20'];
        if (strlen($packed) === 16 && !$this->inRange($packed, '2000::/3')) { return false; }
        foreach ($ranges as $range) { if ($this->inRange($packed, $range)) { return false; } }
        return true;
    }

    private function inRange(string $ip, string $range): bool
    {
        [$network, $bits] = explode('/', $range); $network = inet_pton($network);
        if (strlen($ip) !== strlen($network)) { return false; }
        $bytes = intdiv((int) $bits, 8); $rest = (int) $bits % 8;
        return substr($ip, 0, $bytes) === substr($network, 0, $bytes)
            && (!$rest || ((ord($ip[$bytes]) ^ ord($network[$bytes])) & (255 << (8 - $rest))) === 0);
    }
}
