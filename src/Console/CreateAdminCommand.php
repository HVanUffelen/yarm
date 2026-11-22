<?php

namespace Yarm\Yarm\Console;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Throwable;
use Yarm\Yarm\Models\Option;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Services\ReferenceDataResolver;

class CreateAdminCommand extends Command
{
    protected $signature = 'yarm:create-admin
                            {--name= : Administrator name}
                            {--email= : Administrator email address}
                            {--password-env= : Name of an environment variable containing the password}';

    protected $description = 'Create a YARM administrator without default credentials';

    public function handle(): int
    {
        foreach (['users', 'roles4users', 'roles4user_user', 'options'] as $table) {
            if (!Schema::hasTable($table)) {
                $this->error("Required table [{$table}] is missing. Run the YARM migrations first.");
                return self::FAILURE;
            }
        }

        $resolver = app(ReferenceDataResolver::class);
        $adminRoleId = $resolver->userRoleId('admin');
        $adminRole = $adminRoleId === null ? null : Roles4user::find($adminRoleId);
        if ($adminRole === null) {
            $this->error('The admin role is missing. Seed the YARM reference data before creating an administrator.');
            return self::FAILURE;
        }

        $name = $this->resolveValue('name', 'Administrator name');
        $email = Str::lower($this->resolveValue('email', 'Administrator email'));
        [$password, $passwordConfirmation] = $this->resolvePassword();

        if ($password === null || $passwordConfirmation === null) {
            return self::FAILURE;
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255', 'not_regex:/<[^>]*/'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->mixedCase()->numbers()->symbols(),
            ],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        try {
            $user = DB::transaction(function () use ($name, $email, $password, $adminRole, $resolver): User {
                $user = new User();
                $user->name = $name;
                $user->email = $email;
                $user->email_verified_at = now();
                $user->enabled = 'true';
                $user->password = Hash::make($password);
                $user->save();

                $user->roles()->syncWithoutDetaching([$adminRole->getKey()]);

                Option::query()->create([
                    'user_id' => $user->getKey(),
                    'language' => $resolver->languageId(config('yarm.default_language', 'eng')),
                    'language_target' => $resolver->languageId(config('yarm.default_target_language', 'ger')),
                    'export_style' => $resolver->formatId(config('yarm.default_export_format', 'PDF')),
                    'view_style' => $resolver->styleId(config('yarm.default_view_style', 'YARM')),
                    'max_elastic' => (int) config('yarm.maximum_fulltext', 50),
                    'sortorder' => (string) config(
                        'yarm.standard_sort_order',
                        'author,title,container,year,edition'
                    ),
                ]);

                return $user;
            });
        } catch (Throwable $exception) {
            report($exception);
            $this->error('The administrator could not be created. Check the application log for details.');
            return self::FAILURE;
        }

        $this->info("Created administrator [{$user->email}].");

        return self::SUCCESS;
    }

    private function resolveValue(string $option, string $question): string
    {
        $value = trim((string) $this->option($option));
        if ($value !== '') {
            return $value;
        }

        if (!$this->input->isInteractive()) {
            return '';
        }

        return trim((string) $this->ask($question));
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function resolvePassword(): array
    {
        $environmentVariable = trim((string) $this->option('password-env'));
        if ($environmentVariable !== '') {
            if (!preg_match('/^[A-Z_][A-Z0-9_]*$/', $environmentVariable)) {
                $this->error('The password environment variable name is invalid.');
                return [null, null];
            }

            $password = getenv($environmentVariable);
            if ($password === false || $password === '') {
                $this->error("Environment variable [{$environmentVariable}] is empty or unavailable.");
                return [null, null];
            }

            return [$password, $password];
        }

        if (!$this->input->isInteractive()) {
            $this->error('Use --password-env for non-interactive administrator creation.');
            return [null, null];
        }

        return [
            (string) $this->secret('Password'),
            (string) $this->secret('Confirm password'),
        ];
    }
}
