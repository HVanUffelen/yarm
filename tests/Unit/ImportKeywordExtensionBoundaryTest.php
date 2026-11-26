<?php

namespace Yarm\Yarm\Tests\Unit;

use Tests\TestCase;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Http\Controllers\ImportController;

class ImportKeywordExtensionBoundaryTest extends TestCase
{
    public function test_core_keeps_configured_rules_without_project_derivation(): void
    {
        app()->instance(ExtensionRegistry::class, new ExtensionRegistry);
        config(['yarm-import.profiles.Synthetic' => [
            'dlsek_keywords' => ['vertalingen'],
            'keyword_derivation_rules' => [
                ['prefixes'=>['topic'], 'values'=>['example'=>['GENERIC']]],
            ],
        ]]);
        $controller = app(ImportController::class);
        $method = new \ReflectionMethod($controller, 'deriveImportKeywords');
        $evidence = [];
        $args = [['vertalingen', 'vertalingen in het Duits', 'topic example'], 'Synthetic', &$evidence];
        $this->assertSame(['GENERIC'], $method->invokeArgs($controller, $args));
        $this->assertSame([['keyword'=>'topic example', 'derived'=>['GENERIC'],
            'rule'=>'profile.keyword_derivation_rules', 'location'=>'example']], $evidence);
    }
}
