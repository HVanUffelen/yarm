<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Yarm\Yarm\Services\ReferenceDataResolver;

class LoginVerificationRedirectTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Yarm\Yarm\Middleware\LoadUserRelations::class);
        $this->withoutMiddleware(\Yarm\Yarm\Middleware\SetUserLanguage::class);
        config(['database.default' => 'login_verification', 'database.connections.login_verification' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('login_verification');
        Auth::forgetGuards();
        ReferenceDataResolver::clear();
        Schema::create('users', function ($table) {
            $table->id(); $table->string('name'); $table->string('email'); $table->string('password');
            $table->string('enabled'); $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken(); $table->timestamps();
        });
        Schema::create('roles4users', function ($table) { $table->id(); $table->string('slug'); });
        DB::table('users')->insert(['id' => 1, 'name' => 'Verification Tester',
            'email' => 'verification@example.test', 'password' => Hash::make('test-password'), 'enabled' => 'true']);
    }

    public function test_unverified_login_goes_to_verification_and_allows_resending(): void
    {
        Notification::fake();
        $this->withSession(['url.intended' => '/yarm/search'])->from('/login')
            ->post('/login', ['email' => 'verification@example.test', 'password' => 'test-password'])
            ->assertRedirect(route('verification.notice'));
        $this->assertAuthenticatedAs(User::find(1));
        $this->assertNull(User::find(1)->email_verified_at);
        $this->from(route('verification.notice'))->get(route('verification.resend'))
            ->assertRedirect(route('verification.notice'))->assertSessionHas('resent', true);
        Notification::assertSentTo(User::find(1), VerifyEmail::class);
        $this->assertNull(User::find(1)->email_verified_at);
    }

    public function test_verified_login_keeps_the_intended_destination(): void
    {
        DB::table('users')->where('id', 1)->update(['email_verified_at' => now()]);
        $this->withSession(['url.intended' => '/yarm/search'])->from('/login')
            ->post('/login', ['email' => 'verification@example.test', 'password' => 'test-password'])
            ->assertRedirect('/yarm/search');
        $this->assertAuthenticatedAs(User::find(1));
    }
}
