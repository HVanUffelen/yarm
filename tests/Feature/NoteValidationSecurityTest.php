<?php

namespace Yarm\Yarm\Http\Controllers {
    // Fail deterministically if the former native HTTP path is reintroduced.
    function get_headers($url, ...$arguments) {
        throw new \LogicException('Note validation attempted an HTTP request.');
    }
}

namespace Yarm\Yarm\Tests\Feature {
    use App\Models\User;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Gate;
    use PHPUnit\Framework\Attributes\DataProvider;
    use Tests\TestCase;
    use Yarm\Yarm\Http\Controllers\RefController;
    use Yarm\Yarm\Http\Controllers\ValidationController;

    class NoteValidationSecurityTest extends TestCase {
        protected function setUp(): void {
            parent::setUp();
            config(['app.url' => 'https://catalog.example.test']);
            $this->withoutMiddleware([
                \Yarm\Yarm\Middleware\LoadUserRelations::class,
                \Yarm\Yarm\Middleware\SetUserLanguage::class,
            ]);
        }

        public static function noteCases(): array {
            return [
                'loopback' => ['![cover](http://127.0.0.1:8765/test)', false],
                'private network' => ['![cover](http://10.0.0.1/test)', false],
                'external without image extension' => ['![cover](https://external.example.test/resource)', false],
                'reference image' => ["![cover][img]\n\n[img]: https://external.example.test/resource", false],
                'protocol relative external' => ['![cover](//external.example.test/test)', false],
                'different port' => ['![cover](https://catalog.example.test:8443/test)', false],
                'different scheme' => ['![cover](http://catalog.example.test/test)', false],
                'userinfo' => ['![cover](https://user@catalog.example.test/test)', false],
                'unsafe scheme' => ['![cover](javascript:alert%281%29)', false],
                'relative endpoint' => ['![cover](/yarm/image?filename=test.png)', true],
                'relative path' => ['![cover](images/test.png)', true],
                'same origin' => ['![cover](https://CATALOG.example.test/test)', true],
                'same origin default port' => ['![cover](https://catalog.example.test:443/test)', true],
                'same origin reference' => ["![cover][img]\n\n[img]: /yarm/image?filename=test.png", true],
                'ordinary external link' => ['[source](https://external.example.test/resource)', true],
                'literal code image' => ['`![cover](https://external.example.test/resource)`', true],
                'plain notes' => ["First line\nSecond line", true],
            ];
        }

        #[DataProvider('noteCases')]
        public function test_image_policy_without_network(string $notes, bool $allowed): void {
            $request = Request::create('/', 'POST', ['notes' => $notes]);
            [$valid, $message] = ValidationController::validateRequest($request);
            $this->assertSame($allowed, $valid);
            $this->assertSame($notes, $request->input('notes'));
            if (!$allowed) {
                $this->assertStringContainsString('images from external sites', $message);
            }
        }

        public function test_anonymous_browser_create_is_rejected_before_validation(): void {
            $this->postJson($this->endpoint(), ['edition' => 'invalid'])->assertUnauthorized();
        }

        public function test_user_without_create_permission_is_rejected_before_validation(): void {
            $this->loginWithPermission(false);
            $this->postJson($this->endpoint(), ['edition' => 'invalid'])->assertForbidden();
        }

        public function test_authorized_browser_request_reaches_normal_validation(): void {
            $this->loginWithPermission(true);
            $this->postJson($this->endpoint(), ['edition' => 'invalid'])->assertUnprocessable()
                ->assertJsonValidationErrors('edition');
        }

        public function test_direct_extension_call_cannot_bypass_create_permission(): void {
            $this->loginWithPermission(false);
            $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
            RefController::store(new Request(['edition' => 'invalid']), true);
        }

        public function test_authorized_direct_extension_call_reaches_normal_validation(): void {
            $this->loginWithPermission(true);
            $this->expectException(\Illuminate\Validation\ValidationException::class);
            RefController::store(new Request(['edition' => 'invalid']), true);
        }

        private function endpoint(): string {
            return '/'.strtolower(config('yarm.sys_name')).'/refs';
        }

        private function loginWithPermission(bool $allowed): void {
            $user = new User;
            $user->forceFill(['id' => 1, 'enabled' => 'true']);
            $user->setRelation('roles', collect());
            $user->setRelation('options', null);
            $this->actingAs($user);
            Gate::define('create-ref', fn () => $allowed);
        }
    }
}
