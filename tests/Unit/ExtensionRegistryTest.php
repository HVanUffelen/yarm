<?php

namespace Yarm\Yarm\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Services\ExtensionRegistry;

class ExtensionRegistryTest extends TestCase
{
    public function test_extensions_can_register_capabilities_filters_handlers_actions_views_and_publishers(): void
    {
        $registry = new ExtensionRegistry;
        $actions = [];
        $registry->enable('reading-list', ['restricted' => true]);
        $registry->filter('counter', static fn (int $value): int => $value + 2, 20);
        $registry->filter('counter', static fn (int $value): int => $value * 3, 10);
        $registry->handle('lookup', static fn (string $key): mixed => $key === 'match' ? 'found' : null);
        $registry->action('stored', static function (int $id) use (&$actions): void {
            $actions[] = 'second:'.$id;
        }, 20);
        $registry->action('stored', static function (int $id) use (&$actions): void {
            $actions[] = 'first:'.$id;
        }, 10);
        $registry->relation('shelfBooks');
        $registry->view('navbar.primary', 'package::navbar', 5);
        $registry->installerPublisher('PackageProvider', 'package-config');
        $registry->assetPublisher('PackageProvider', 'package-assets');
        $registry->publisher('LegacyProvider', 'legacy-config');

        $this->assertTrue($registry->enabled('reading-list'));
        $this->assertTrue($registry->option('reading-list', 'restricted'));
        $this->assertSame(8, $registry->apply('counter', 2));
        $this->assertSame('found', $registry->first('lookup', 'match'));
        $this->assertNull($registry->first('lookup', 'missing'));
        $registry->dispatch('stored', 42);
        $registry->dispatch('unregistered', 42);
        $this->assertSame(['first:42', 'second:42'], $actions);
        $this->assertSame(['shelfBooks'], $registry->relations());
        $this->assertSame(['package::navbar'], $registry->views('navbar.primary'));
        $this->assertSame([
            ['provider' => 'PackageProvider', 'tag' => 'package-config'],
            ['provider' => 'LegacyProvider', 'tag' => 'legacy-config'],
        ], $registry->publishers());
        $this->assertSame($registry->publishers(), $registry->installerPublishers());
        $this->assertSame([
            ['provider' => 'PackageProvider', 'tag' => 'package-assets'],
        ], $registry->assetPublishers());
    }

    public function test_core_has_no_named_optional_package_dependencies(): void
    {
        $source = dirname(__DIR__, 2).'/src';
        $forbidden = [
            'Yarm\\Lod',
            'Yarm\\Bookshelf',
            'Yarm\\Phaidra',
            'Yarm\\Tei',
            'Yarm\\Adminnames',
            'Yarm\\Icontxt',
            'Yarm\\Comments',
            'Yarm\\Servicetools',
            "config('bookshelf.",
            "config('phaidra.",
            "config('tei.",
            "config('adminnames.",
            "config('icontxt.",
            "config('icontxtImporter.",
            "config('comments.",
            "config('servicetools.",
            'icontxt::',
            'comments::',
            'servicetools::',
        ];

        $violations = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source));
        foreach ($iterator as $file) {
            if (!$file->isFile() || !in_array($file->getExtension(), ['php'], true)) {
                continue;
            }
            if (str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR)
                || str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'Includes'.DIRECTORY_SEPARATOR)) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            foreach ($forbidden as $needle) {
                if (str_contains($contents, $needle)) {
                    $violations[] = $file->getPathname().' contains '.$needle;
                }
            }
        }

        $this->assertSame([], $violations, implode("\n", $violations));
    }
}
