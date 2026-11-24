<?php
namespace Yarm\Yarm\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Yarm\Yarm\Services\PublicUrlPolicy;
use Yarm\Yarm\Services\SafeRemoteFetcher;

class SafeRemoteFetchTest extends TestCase
{
    public static function blockedUrls(): array
    {
        return array_map(fn ($url) => [$url], ['file:///etc/passwd','ftp://8.8.8.8/a','gopher://8.8.8.8/',
            'http://127.0.0.1/','http://127.0.0.1./','http://127.1/','http://2130706433/','http://0x7f000001/',
            'http://0177.0.0.1/','http://0.0.0.0/','http://10.1.2.3/','http://172.16.1.1/','http://192.168.1.1/',
            'http://169.254.169.254/','http://100.100.100.200/','http://192.0.2.1/','http://198.19.1.1/',
            'http://224.0.0.1/','http://[::1]/','http://[::ffff:127.0.0.1]/','http://[fc00::1]/',
            'http://[fe80::1]/','http://[2002:7f00:1::]/','https://user:secret@8.8.8.8/',
            'https://8.8.8.8:8443/','https://8.8.8.8/%0d%0aHeader:x','https://8.8.8.8\\@127.0.0.1/']);
    }

    #[DataProvider('blockedUrls')]
    public function test_unsafe_destinations_are_rejected_without_transport(string $url): void
    {
        $fetcher = $this->fetcher(new PublicUrlPolicy, []);
        try { $fetcher->get($url); $this->fail('Unsafe URL accepted.'); }
        catch (\RuntimeException) { $this->assertSame([], $fetcher->calls); }
    }

    private function policy(array $answers): PublicUrlPolicy
    {
        return new class($answers) extends PublicUrlPolicy {
            public function __construct(private array $answers) {}
            protected function addresses(string $host): array { return count($this->answers) > 1 ? array_shift($this->answers) : ($this->answers[0] ?? []); }
        };
    }

    private function fetcher(PublicUrlPolicy $policy, array $responses): SafeRemoteFetcher
    {
        return new class($policy, $responses) extends SafeRemoteFetcher {
            public array $calls = [];
            public function __construct($policy, private array $responses) { parent::__construct($policy); }
            protected function send(string $method, array $target, int $maxBytes, float $timeout): array {
                $this->calls[] = compact('method', 'target', 'maxBytes', 'timeout');
                return array_shift($this->responses);
            }
        };
    }

    public function test_public_address_is_resolved_and_pinned_for_each_redirect(): void
    {
        $fetcher = $this->fetcher($this->policy([['8.8.8.8'], ['9.9.9.9']]), [
            ['status' => 302, 'headers' => ['location' => '/final'], 'body' => ''],
            ['status' => 200, 'headers' => [], 'body' => 'PUBLIC_CONTENT'],
        ]);
        $this->assertSame('PUBLIC_CONTENT', $fetcher->get('https://public.example/start')['body']);
        $this->assertSame('8.8.8.8', $fetcher->calls[0]['target']['ip']);
        $this->assertSame('9.9.9.9', $fetcher->calls[1]['target']['ip']);
        $this->assertSame('https://public.example/final', $fetcher->calls[1]['target']['url']);
    }

    public function test_redirect_to_private_address_and_dns_rebinding_are_blocked(): void
    {
        foreach (['http://169.254.169.254/', '/same-host'] as $location) {
            $fetcher = $this->fetcher($this->policy([['8.8.8.8'], ['127.0.0.1']]), [
                ['status' => 302, 'headers' => ['location' => $location], 'body' => ''],
            ]);
            try { $fetcher->get('http://public.example/start'); $this->fail('Unsafe redirect followed.'); }
            catch (\RuntimeException) { $this->assertCount(1, $fetcher->calls); }
        }
    }

    public function test_mixed_public_private_dns_answers_are_denied(): void
    {
        $fetcher = $this->fetcher($this->policy([['8.8.8.8', '10.0.0.1']]), []);
        try { $fetcher->head('https://public.example'); $this->fail('Mixed DNS answers accepted.'); }
        catch (\RuntimeException) { $this->assertSame([], $fetcher->calls); }
    }

    public function test_redirect_loop_and_https_downgrade_are_denied(): void
    {
        foreach (['/loop', 'http://public.example/plain'] as $location) {
            $responses = array_fill(0, 6, ['status' => 302, 'headers' => ['location' => $location], 'body' => '']);
            $fetcher = $this->fetcher($this->policy([['8.8.8.8']]), $responses);
            try { $fetcher->get('https://public.example/start'); $this->fail('Unsafe redirect accepted.'); }
            catch (\RuntimeException) { $this->assertLessThanOrEqual(6, count($fetcher->calls)); }
        }
    }
}
