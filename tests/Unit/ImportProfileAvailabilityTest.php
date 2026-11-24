<?php

namespace Yarm\Yarm\Tests\Unit;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ImportController;
use Yarm\Yarm\Services\ImportProfileRegistry;
use Yarm\Yarm\Services\ImportProfileService;
use Yarm\Yarm\Services\ImportWorkflowService;

class ImportProfileAvailabilityTest extends TestCase
{
    private function profiles(): ImportProfileService
    {
        config(['yarm-import.profiles' => []]);
        $service = new ImportProfileService(new ImportProfileRegistry([
            'general' => ['keyword_import' => true],
            'SUSPENDED' => ['aliases' => ['suspended alias'], 'source_library' => 'Suspended catalogue',
                'enabled_for_import' => false, 'import_disabled_message' => 'This source is paused.', 'keyword_import' => false],
            'ACTIVE' => ['source_library' => 'Active catalogue'],
        ]));
        $this->app->instance(ImportProfileService::class, $service);
        return $service;
    }

    public function test_suspended_sources_are_hidden_but_their_matching_and_mappings_remain_available(): void
    {
        $service = $this->profiles();
        $this->assertSame(['ACTIVE'], $service->configuredSourceKeys());
        foreach (['SUSPENDED', 'suspended alias', 'Suspended catalogue'] as $source) {
            $this->assertSame('This source is paused.', $service->importDisabledReason($source));
            $this->assertSame('SUSPENDED', $service->profileForSource($source)['key']);
            $this->assertFalse($service->shouldImportKeywords($source));
        }
        $this->assertNull($service->importDisabledReason('ACTIVE'));
        $this->assertNull($service->importDisabledReason(''));
        config(['yarm-import.profiles.SUSPENDED.enabled_for_import' => true]);
        $this->assertNull($service->importDisabledReason('suspended alias'));
        $this->assertContains('SUSPENDED', $service->configuredSourceKeys());
    }

    public function test_suspended_source_stops_the_shared_workflow_before_conversion_or_writes(): void
    {
        $this->profiles();
        $unexpected = static fn () => throw new \RuntimeException('A suspended import reached conversion or persistence.');
        $result = app(ImportWorkflowService::class)->process(
            Request::create('/import-data', 'POST', ['datasource' => 'suspended alias', 'records' => 'input']),
            $unexpected, $unexpected, $unexpected, $unexpected
        );
        $this->assertFalse($result['success']);
        $this->assertSame('This source is paused.', $result['message']);
    }

    public function test_suspended_source_cannot_create_a_background_job(): void
    {
        $this->profiles();
        Queue::fake();
        $response = app(ImportController::class)->import(Request::create('/import-data', 'POST', [
            'datasource' => 'Suspended catalogue', 'records' => 'input', 'run_in_background' => 1,
        ]));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('This source is paused.', session('alert-danger'));
        Queue::assertNothingPushed();
    }

}
