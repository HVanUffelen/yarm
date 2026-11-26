<?php

namespace Yarm\Yarm\Tests\Unit;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Yarm\Yarm\Services\NameAuthorityEnrichmentService;

class ViafIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['yarm-viaf.lookups_enabled' => true]);
    }

    public function test_cluster_uses_documented_host_and_normalizes_keys_without_modifying_values(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://viaf.org/viaf/123' => Http::response([
            'ns1:VIAFCluster' => ['ns1:viafID' => 123,
                'ns1:mainHeadings' => ['ns1:data' => ['ns1:text' => 'Publisher ns1: literal']],
                'ns1:sources' => ['ns1:source' => ['DNB|2025548-2']]],
        ])]);
        $cluster = app(NameAuthorityEnrichmentService::class)->getViafCluster('123');
        $this->assertSame(123, $cluster['viafID']);
        $this->assertSame('Publisher ns1: literal', $cluster['mainHeadings']['data']['text']);
        Http::assertSent(fn ($request) => $request->url() === 'https://viaf.org/viaf/123'
            && $request->hasHeader('Accept', 'application/json'));
    }

    public function test_html_success_is_an_error_not_an_empty_cluster(): void
    {
        Http::fake(['*' => Http::response('<html>VIAF</html>', 200)]);
        $this->expectException(\JsonException::class);
        app(NameAuthorityEnrichmentService::class)->getViafCluster('123');
    }

    public function test_provider_failure_is_not_cached_as_no_candidates(): void
    {
        Http::fake(['*' => Http::response([], 503)]);
        $this->expectException(\Illuminate\Http\Client\RequestException::class);
        app(NameAuthorityEnrichmentService::class)->getViafAutosuggest('Reclam');
    }

    public function test_autosuggest_preserves_a_valid_empty_result(): void
    {
        Http::fake(['*' => Http::response(['query' => 'unknown', 'result' => null])]);
        $this->assertNull(app(NameAuthorityEnrichmentService::class)->getViafAutosuggest('unknown')['result']);
    }

    public function test_wrong_cluster_id_is_rejected(): void
    {
        Http::fake(['*' => Http::response(['viafID' => '456'])]);
        $this->expectException(\UnexpectedValueException::class);
        app(NameAuthorityEnrichmentService::class)->getViafCluster('123');
    }

    public function test_large_identifiers_remain_exact_strings(): void
    {
        Http::fake(['*' => Http::response('{"ns1:VIAFCluster":{"ns1:viafID":5212169442789425340006}}')]);
        $this->assertSame('5212169442789425340006', app(NameAuthorityEnrichmentService::class)
            ->getViafCluster('5212169442789425340006')['viafID']);
    }

    public function test_abandoned_cluster_is_not_silently_replaced(): void
    {
        Http::fake(['*' => Http::response(['ns0:abandoned_viaf_record' => [
            'ns0:redirect' => ['ns1:viafID' => 153884310, 'ns0:directto' => 123642479],
        ]])]);
        $this->expectExceptionMessage('replacement 123642479 requires review');
        app(NameAuthorityEnrichmentService::class)->getViafCluster('153884310');
    }

    public function test_source_lookup_handles_namespaced_wrapper(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://viaf.org/viaf/sourceID/*' => Http::response([
            'ns1:VIAFCluster' => ['ns1:viafID' => 24602065],
        ])]);
        $service = app(NameAuthorityEnrichmentService::class);
        $method = new \ReflectionMethod($service, 'findViafFromSourceId');
        $result = $method->invoke($service, 'DNB', '118540238');
        $this->assertSame('matched', $result['status']);
        $this->assertSame('24602065', $result['viaf_id']);
        Http::assertSent(fn ($request) => rawurldecode($request->url()) === 'https://viaf.org/viaf/sourceID/DNB|118540238');
    }

    public function test_controller_reports_provider_failure_as_bad_gateway(): void
    {
        Http::fake(['*' => Http::response('<html>unexpected</html>')]);
        $response = \Yarm\Yarm\Http\Controllers\ViafController::getViafDataWithId(
            \Illuminate\Http\Request::create('/', 'GET', ['Id' => '123'])
        );
        $this->assertSame(502, $response->getStatusCode());
    }
}
