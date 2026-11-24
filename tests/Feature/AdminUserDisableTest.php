<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminUserDisableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'disable_test', 'database.connections.disable_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        $this->withoutMiddleware([
            \Yarm\Yarm\Middleware\LoadUserRelations::class,
            \Yarm\Yarm\Middleware\SetUserLanguage::class,
        ]);
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email'); $t->string('password');
            $t->string('enabled'); $t->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id(); $t->morphs('tokenable'); $t->string('name'); $t->string('token', 64)->unique();
            $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable(); $t->timestamps();
        });
        Gate::define('admin', fn ($user) => $user->id === 1);
        foreach ([1, 2] as $id) {
            $user = new User;
            $user->forceFill(['id' => $id, 'name' => 'User '.$id, 'email' => 'user'.$id.'@example.test',
                'password' => 'secret', 'enabled' => 'true'])->save();
        }
    }

    private function endpoint(int $id): string
    {
        return '/'.strtolower(config('yarm.sys_name')).'/adminTables/user&id'.$id;
    }

    public function test_admin_can_disable_another_user_and_revoke_only_their_tokens(): void
    {
        $admin = User::findOrFail(1);
        $target = User::findOrFail(2);
        $admin->createToken('admin');
        $target->createToken('target');
        $this->actingAs($admin)->deleteJson($this->endpoint(2))
            ->assertOk()->assertJsonPath('id', 2)->assertJsonPath('enabled', 'false');
        $this->assertSame('false', $target->fresh()->enabled);
        $this->assertSame(0, $target->tokens()->count());
        $this->assertSame(1, $admin->tokens()->count());
    }

    public function test_admin_cannot_disable_their_own_account(): void
    {
        $admin = User::findOrFail(1);
        $admin->createToken('admin');
        $this->actingAs($admin)->deleteJson($this->endpoint(1))
            ->assertStatus(400)->assertJsonPath('errors.0', 'You can not delete yourself.');
        $this->assertSame('true', $admin->fresh()->enabled);
        $this->assertSame(1, $admin->tokens()->count());
    }

    public function test_non_admin_cannot_disable_a_user(): void
    {
        $this->actingAs(User::findOrFail(2))->deleteJson($this->endpoint(1))->assertForbidden();
        $this->assertSame('true', User::findOrFail(1)->enabled);
    }
}
