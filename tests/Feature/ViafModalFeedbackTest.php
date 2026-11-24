<?php
namespace Yarm\Yarm\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ViafModalFeedbackTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $writer=(new \App\Models\User)->forceFill(['id'=>999,'enabled'=>'true']);
        $writer->setRelation('roles',collect());
        $this->actingAs($writer);
        $this->withoutMiddleware([\Yarm\Yarm\Middleware\LoadUserRelations::class,\Yarm\Yarm\Middleware\SetUserLanguage::class]);
        \Illuminate\Support\Facades\Gate::define('create-ref',fn()=>true);
        $this->path = sys_get_temp_dir().'/viaf-modal-'.bin2hex(random_bytes(8));
        CarbonImmutable::setTestNow('2026-11-05 10:00:00 UTC');
        config(['yarm-viaf.lookups_enabled'=>true, 'yarm-viaf.enabled'=>true,
            'yarm-viaf.ledger'=>$this->path, 'yarm-viaf.backlog'=>$this->path.'.backlog',
            'yarm-viaf.daily_budget'=>1, 'yarm-viaf.provider_reserve'=>0]);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        foreach (glob($this->path.'*') as $file) unlink($file);
        parent::tearDown();
    }

    public function test_exhausted_daily_limit_reports_retry_time_for_both_modal_actions_without_queueing(): void
    {
        file_put_contents($this->path, json_encode(['attempts'=>[CarbonImmutable::now()->timestamp]]));
        Http::fake();
        foreach (['/viafGetDataWithId?Id=777', '/viafAutoSuggest?Name=Example'] as $url) {
            $response = $this->getJson($url)->assertStatus(429)
                ->assertJsonPath('code', 'viaf_deferred')
                ->assertJsonPath('retry_at', '2026-11-06T00:00:00Z')
                ->assertJsonPath('retry_after', 50400)
                ->assertHeader('Retry-After', '50400');
            $this->assertStringContainsString('daily', $response->json('message'));
            $this->assertStringContainsString('not queued', $response->json('message'));
        }
        Http::assertNothingSent();
        $this->assertFileDoesNotExist($this->path.'.backlog');
    }

    public function test_provider_pause_is_reported_and_blocks_subsequent_requests(): void
    {
        Http::fake(['viaf.org/*'=>Http::response([], 429, ['Retry-After'=>'300'])]);
        $this->getJson('/viafGetDataWithId?Id=777')->assertStatus(429)
            ->assertJsonPath('retry_after', 300)->assertHeader('Retry-After', '300');
        $this->getJson('/viafGetDataWithId?Id=777')->assertStatus(429);
        Http::assertSentCount(1);
    }

    public function test_disabled_lookup_is_explicit_and_sends_no_request(): void
    {
        config(['yarm-viaf.lookups_enabled'=>false]);
        Http::fake();
        $this->getJson('/viafAutoSuggest?Name=Example')->assertForbidden()->assertJsonPath('code', 'viaf_disabled');
        Http::assertNothingSent();
    }

    public function test_ledger_error_is_sanitized_and_retryable(): void
    {
        file_put_contents($this->path, '{private broken state');
        Http::fake();
        $response = $this->getJson('/viafGetDataWithId?Id=777')->assertStatus(503)
            ->assertJsonPath('code', 'viaf_unavailable')->assertJsonPath('retry_after', 300);
        $this->assertStringNotContainsString($this->path, $response->getContent());
        $this->assertStringNotContainsString('private', $response->getContent());
        Http::assertNothingSent();
    }

    public function test_success_and_invalid_identifier_contracts_are_preserved(): void
    {
        Http::fake(['viaf.org/*'=>Http::response(['viafID'=>'777', 'birthDate'=>'1900'])]);
        $this->getJson('/viafGetDataWithId?Id=bad')->assertStatus(422);
        $this->getJson('/viafGetDataWithId?Id=777')->assertOk()
            ->assertJsonPath('viafID', '777')->assertJsonPath('birthDate', '1900');
        Http::assertSentCount(1);
    }

    public function test_other_provider_errors_keep_the_generic_error_response(): void
    {
        Http::fake(['viaf.org/*'=>Http::response('private upstream body', 503)]);
        $this->getJson('/viafGetDataWithId?Id=777')->assertStatus(502)
            ->assertExactJson(['error'=>'VIAF lookup failed. Please try again later.']);
    }
}
