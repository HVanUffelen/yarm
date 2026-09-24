<?php

namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\ExtensionRegistry;

class PublishAssetsCommand extends Command
{
    protected $signature = 'yarm:assets';

    protected $description = 'Refresh core and installed extension assets';

    public function handle(ExtensionRegistry $extensions): int
    {
        if ($this->publish('Yarm\\Yarm\\YarmServiceProvider', 'public') !== self::SUCCESS) {
            return self::FAILURE;
        }

        foreach ($extensions->assetPublishers() as $publisher) {
            if ($this->publish($publisher['provider'], $publisher['tag']) !== self::SUCCESS) {
                return self::FAILURE;
            }
        }

        $this->info('Published Yarm and extension assets.');

        return self::SUCCESS;
    }

    private function publish(string $provider, string $tag): int
    {
        return $this->call('vendor:publish', [
            '--provider' => $provider,
            '--tag' => $tag,
            '--force' => true,
        ]);
    }
}
