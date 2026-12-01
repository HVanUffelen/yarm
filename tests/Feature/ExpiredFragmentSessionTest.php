<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use Yarm\Yarm\Middleware\EnsureOptionalWebLogin;

class ExpiredFragmentSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['yarm.login_obligatory' => true]);
        Route::middleware(['web', EnsureOptionalWebLogin::class])->get('/_expired-fragment', fn () => '<div>Identifiers</div>');
    }

    public function test_html_ajax_requests_receive_401_instead_of_a_login_redirect(): void
    {
        $this->get('/_expired-fragment', ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'])
            ->assertStatus(401)->assertJson(['login_url' => route('login')])->assertDontSee('<form', false);
    }

    public function test_normal_admin_navigation_redirects_to_login(): void
    {
        $this->get('/_expired-fragment')->assertRedirect(route('login'));
    }

    public function test_optional_login_installations_keep_public_fragment_access(): void
    {
        config(['yarm.login_obligatory' => false]);
        $this->get('/_expired-fragment', ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'])
            ->assertOk()->assertSee('Identifiers');
    }

    public function test_layout_session_context_compiles_as_safe_json(): void
    {
        $layout = file_get_contents(__DIR__.'/../../src/views/layouts/app.blade.php');
        preg_match('/^.*YARM.session = .*$/m', $layout, $matches);
        $html = \Illuminate\Support\Facades\Blade::render($matches[0], ['webSessionContext' => [
            'website' => false, 'login_url' => 'https://catalog.test/login',
        ]]);
        $this->assertStringContainsString('"website":false', $html);
        $this->assertStringContainsString('YARM.session = ', $html);
    }
}
