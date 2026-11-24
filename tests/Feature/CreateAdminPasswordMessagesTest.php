<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\YarmServiceProvider;

class CreateAdminPasswordMessagesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Roles4user::query()->where('slug', 'admin')->exists()) {
            $role = new Roles4user();
            $role->role = 'Admin';
            $role->slug = 'admin';
            $role->permissions = json_encode(['admin' => true], JSON_THROW_ON_ERROR);
            $role->enabled = 'true';
            $role->save();
        }

        // Check the language files in the package, not the host application's published copies.
        app()->useLangPath(dirname((new \ReflectionClass(YarmServiceProvider::class))->getFileName()).'/lang');
        foreach (['translation.loader', 'translator', 'validator'] as $service) {
            app()->forgetInstance($service);
        }
        (new \Illuminate\Translation\TranslationServiceProvider(app()))->register();
        (new \Illuminate\Validation\ValidationServiceProvider(app()))->register();
        Lang::clearResolvedInstances();
        Validator::clearResolvedInstances();
        Lang::setFallback('en');
        Lang::setLocale('en');
    }

    /** Runs the real command with a rejected password and returns its output. */
    private function outputFor(string $password): string
    {
        putenv('YARM_TEST_ADMIN_PASSWORD='.$password);

        try {
            $this->assertSame(1, Artisan::call('yarm:create-admin', [
                '--name' => 'Password Messages Admin',
                '--email' => 'password-messages@example.test',
                '--password-env' => 'YARM_TEST_ADMIN_PASSWORD',
            ]));
        } finally {
            putenv('YARM_TEST_ADMIN_PASSWORD');
        }

        return Artisan::output();
    }

    public function test_each_unmet_requirement_has_a_readable_message(): void
    {
        $length = 'The password must be at least 12 characters.';
        $case = 'The password must contain at least one uppercase and one lowercase letter.';
        $number = 'The password must contain at least one number.';
        $symbol = 'The password must contain at least one symbol.';

        $expected = [
            'weak' => [$length, $case, $number, $symbol],
            'Short1!' => [$length],
            'securepassword1!' => [$case],
            'SecurePassword!' => [$number],
            'SecurePassword1' => [$symbol],
        ];

        foreach ($expected as $password => $messages) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $this->outputFor($password)))));
            $this->assertEqualsCanonicalizing($messages, $lines, $password);
        }
    }

    public function test_no_language_shows_an_untranslated_message_key(): void
    {
        foreach (glob(lang_path('*'), GLOB_ONLYDIR) as $directory) {
            $locale = basename($directory);
            Lang::setLocale($locale);
            $output = $this->outputFor('weak');

            $this->assertNotSame('', trim($output), $locale);
            $this->assertStringNotContainsString('validation.', $output, $locale);
            $this->assertStringNotContainsString(':attribute', $output, $locale);
        }
    }
}
