<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Env;
use Tests\TestCase;
use Yarm\Yarm\YarmServiceProvider;

class ViafSettingCompatibilityTest extends TestCase
{
    public function test_new_setting_controls_ui_and_requests_and_overrides_legacy(): void
    {
        $this->checkSettings('false', 'true', false);
        $this->checkSettings('true', 'false', true);
    }

    public function test_legacy_only_setting_controls_ui_and_requests(): void
    {
        $this->checkSettings(null, 'false', false);
        $this->checkSettings(null, 'true', true);
    }

    public function test_unconfigured_upgrade_preserves_default_enabled(): void
    {
        $this->checkSettings(null, null, true);
    }

    private function checkSettings(?string $current, ?string $legacy, bool $expected): void
    {
        $repository = Env::getRepository();
        $previous = [];
        foreach (['YARM_VIAF_ENABLED'=>$current, 'YARM_VIAF'=>$legacy] as $key=>$value) {
            $previous[$key] = $repository->get($key);
            $repository->clear($key);
            if ($value !== null) $repository->set($key, $value);
        }
        try {
            $path = dirname(__DIR__, 2).'/src/config/';
            $settings = require $path.'yarm.php';
            $this->assertSame($expected, $settings['viaf']);
            config(['yarm.viaf'=>true]); // Old published configuration still has a UI-only value.
            $lookups = require $path.'yarm-viaf.php';
            $this->assertSame($expected, $lookups['lookups_enabled']);
            config(['yarm-viaf'=>$lookups]);
            (new YarmServiceProvider($this->app))->register();
            $this->assertSame($expected, config('yarm.viaf'));
        } finally {
            foreach ($previous as $key=>$value) {
                $repository->clear($key);
                if ($value !== null) $repository->set($key, $value);
            }
        }
    }
}
