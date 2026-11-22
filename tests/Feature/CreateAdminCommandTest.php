<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Services\ReferenceDataResolver;

class CreateAdminCommandTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureAdminRoleExists();
        $this->ensureOptionReferenceDataExists();
    }

    public function test_it_creates_an_administrator_with_options_and_the_admin_role(): void
    {
        $this->artisan('yarm:create-admin')
            ->expectsQuestion('Administrator name', 'Open Source Admin')
            ->expectsQuestion('Administrator email', 'ADMIN@example.test')
            ->expectsQuestion('Password', 'SecurePassword1!')
            ->expectsQuestion('Confirm password', 'SecurePassword1!')
            ->expectsOutputToContain('Created administrator [admin@example.test].')
            ->assertSuccessful();

        $user = User::query()->where('email', 'admin@example.test')->firstOrFail();

        $this->assertSame('Open Source Admin', $user->name);
        $this->assertSame('true', $user->enabled);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('SecurePassword1!', $user->password));
        $this->assertTrue($user->roles()->where('slug', 'admin')->exists());
        $this->assertNotNull($user->options);
    }

    public function test_it_rejects_a_duplicate_email_without_changing_the_existing_user(): void
    {
        $existing = User::factory()->create(['email' => 'existing@example.test']);
        putenv('YARM_TEST_ADMIN_PASSWORD=SecurePassword1!');

        try {
            $this->artisan('yarm:create-admin', [
                '--name' => 'Second Admin',
                '--email' => 'existing@example.test',
                '--password-env' => 'YARM_TEST_ADMIN_PASSWORD',
            ])->assertFailed();
        } finally {
            putenv('YARM_TEST_ADMIN_PASSWORD');
        }

        $this->assertSame(1, User::query()->where('email', $existing->email)->count());
    }

    public function test_it_rejects_a_weak_password(): void
    {
        putenv('YARM_TEST_ADMIN_PASSWORD=weak');

        try {
            $this->artisan('yarm:create-admin', [
                '--name' => 'Weak Password Admin',
                '--email' => 'weak@example.test',
                '--password-env' => 'YARM_TEST_ADMIN_PASSWORD',
            ])->assertFailed();
        } finally {
            putenv('YARM_TEST_ADMIN_PASSWORD');
        }

        $this->assertFalse(User::query()->where('email', 'weak@example.test')->exists());
    }

    private function ensureAdminRoleExists(): void
    {
        if (Roles4user::query()->where('slug', 'admin')->exists()) {
            return;
        }

        $role = new Roles4user();
        $role->role = 'Admin';
        $role->slug = 'admin';
        $role->permissions = json_encode(['admin' => true], JSON_THROW_ON_ERROR);
        $role->enabled = 'true';
        $role->save();
    }

    private function ensureOptionReferenceDataExists(): void
    {
        foreach ([
            'languages' => [
                ['id' => 9901, 'name' => 'English', 'code' => 'eng', 'enabled' => 'true'],
                ['id' => 9902, 'name' => 'German', 'code' => 'ger', 'enabled' => 'true'],
            ],
            'formats' => [
                ['id' => 9903, 'name' => 'PDF', 'enabled' => 'true', 'order' => 'test'],
            ],
            'styles' => [
                ['id' => 9904, 'name' => 'YARM', 'enabled' => 'true', 'order' => 'test'],
            ],
        ] as $table => $rows) {
            foreach ($rows as $row) {
                if (!DB::table($table)->where('id', $row['id'])->exists()) {
                    DB::table($table)->insert($row);
                }
            }
        }

        ReferenceDataResolver::clear();
    }
}
