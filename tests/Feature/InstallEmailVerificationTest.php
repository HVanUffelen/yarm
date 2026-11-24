<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Console\OutputStyle;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;
use Yarm\Yarm\Console\InstallCommand;

class InstallEmailVerificationTest extends TestCase
{
    public function test_user_contract_patch_preserves_custom_interfaces_comments_and_methods_and_is_idempotent(): void
    {
        $method = new \ReflectionMethod(InstallCommand::class, 'addEmailVerificationContract');
        $command = new InstallCommand;
        foreach ([
            '// use Illuminate\\Contracts\\Auth\\MustVerifyEmail;' . "\n" . 'class User extends Base',
            'class User extends Base implements CustomContract',
            'class User extends Base // installation comment',
            'use Illuminate\\Contracts\\Auth\\MustVerifyEmail as VerifiedUser; class User extends Base implements VerifiedUser',
            'use Illuminate\\Contracts\\Auth\\MustVerifyEmail; class User extends Base implements MustVerifyEmail',
            'use Illuminate\\Contracts\\Auth\\{MustVerifyEmail as VerifiedUser}; class User extends Base implements VerifiedUser',
            'class User extends Base implements \\Illuminate\\Contracts\\Auth\\MustVerifyEmail',
        ] as $header) {
            $namespace = 'VerificationFixture'.bin2hex(random_bytes(4));
            $source = "<?php\nnamespace $namespace;\nuse Illuminate\\Foundation\\Auth\\User as Base;\ninterface CustomContract {}\n$header\n{ public function customValue() { return 'preserved'; } }\n";
            $patched = $method->invoke($command, $source);
            $this->assertSame($patched, $method->invoke($command, $patched));
            $this->assertStringContainsString("public function customValue() { return 'preserved'; }", $patched);
            eval('?>'.$patched);
            $user = new ($namespace.'\\User');
            $this->assertInstanceOf(MustVerifyEmail::class, $user);
            $this->assertSame('preserved', $user->customValue());
            if (str_contains($header, 'implements CustomContract')) {
                $this->assertInstanceOf($namespace.'\\CustomContract', $user);
            }
        }
    }

    public function test_installer_updates_existing_user_model_once_without_replacing_custom_code(): void
    {
        $originalPath = $this->app->path();
        $fixturePath = sys_get_temp_dir().'/yarm-verification-'.bin2hex(random_bytes(8));
        mkdir($fixturePath.'/Models', 0777, true);
        $source = "<?php\nnamespace App\\Models;\nuse Illuminate\\Foundation\\Auth\\User as Authenticatable;\nuse Laravel\\Sanctum\\HasApiTokens;\nuse Yarm\\Yarm\\Traits\\Users4Yarm;\nclass User extends Authenticatable\n{\n    use HasApiTokens, Users4Yarm;\n    public function customValue() { return 'local'; }\n}\n";
        file_put_contents($fixturePath.'/Models/User.php', $source);
        try {
            $this->app->useAppPath($fixturePath);
            $command = new InstallCommand;
            $command->setLaravel($this->app);
            $command->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));
            $method = new \ReflectionMethod($command, 'checkUserModel');
            $method->invoke($command);
            $patched = file_get_contents($fixturePath.'/Models/User.php');
            $this->assertStringContainsString('implements \\Illuminate\\Contracts\\Auth\\MustVerifyEmail', $patched);
            $this->assertStringContainsString("public function customValue() { return 'local'; }", $patched);
            $method->invoke($command);
            $this->assertSame($patched, file_get_contents($fixturePath.'/Models/User.php'));
        } finally {
            $this->app->useAppPath($originalPath);
            \Illuminate\Support\Facades\File::deleteDirectory($fixturePath);
        }
    }
}
