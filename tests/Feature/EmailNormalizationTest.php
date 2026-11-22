<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\Auth\LoginController;
use Yarm\Yarm\Http\Controllers\Auth\RegisterController;

class EmailNormalizationTest extends TestCase
{
    public function test_mixed_case_login_and_registration_uniqueness_work_on_sqlite(): void
    {
        $originalDefault = config('database.default');
        $connection = 'email-normalization-sqlite';

        config([
            'database.default' => $connection,
            "database.connections.{$connection}" => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge($connection);
        Auth::forgetGuards();

        try {
            Schema::connection($connection)->create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->string('enabled')->default('true');
                $table->rememberToken();
                $table->timestamps();
            });

            DB::connection($connection)->table('users')->insert([
                'name' => 'Legacy administrator',
                'email' => 'Admin@Example.test',
                'password' => Hash::make('Correct-password-1!'),
                'enabled' => 'true',
            ]);

            $login = new class extends LoginController {
                public function validateRequest(Request $request): void
                {
                    $this->validateLogin($request);
                }

                public function attempt(Request $request): bool
                {
                    return $this->attemptLogin($request);
                }
            };
            $request = Request::create('/login', 'POST', [
                'email' => 'ADMIN@example.test',
                'password' => 'Correct-password-1!',
            ]);

            $login->validateRequest($request);

            $this->assertSame('Admin@Example.test', $request->input('email'));
            $this->assertTrue($login->attempt($request));

            $register = new class extends RegisterController {
                public function registrationValidator(array $data)
                {
                    return $this->validator($data);
                }
            };
            $validator = $register->registrationValidator([
                'name' => 'Duplicate administrator',
                'email' => 'admin@example.test',
                'password' => 'Another-password-1!',
                'password_confirmation' => 'Another-password-1!',
            ]);

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('email', $validator->errors()->toArray());

            $newUser = new User();
            $newUser->email = ' New.User@Example.TEST ';
            $this->assertSame('new.user@example.test', $newUser->email);
        } finally {
            Auth::logout();
            Auth::forgetGuards();
            DB::purge($connection);
            config(['database.default' => $originalDefault]);
        }
    }
}
