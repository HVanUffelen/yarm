<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ExportQueryWorkflowService;

class GroupActionExportSeparationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $user = \Mockery::mock(\App\Models\User::class)->makePartial();
        $user->id = 1;
        $user->shouldReceive('isAdmin')->andReturn(true);
        $this->actingAs($user);
        \Illuminate\Support\Facades\Gate::define('update-ref', fn () => true);
    }

    private function postRequest(array $data): Request
    {
        return Request::create('/yarm/export', 'POST', $data);
    }
    public function test_missing_group_returns_an_error_before_searching_or_exporting_including_old_buttons(): void
    {
        $query = \Mockery::mock(ExportQueryWorkflowService::class);
        $query->shouldNotReceive('searchData');
        $this->app->instance(ExportQueryWorkflowService::class, $query);
        foreach (['', 'groups', 'Add/Remove'] as $buttonValue) {
            $response = (new ExportController)->export($this->postRequest([
                'Submit_addremove_groups' => $buttonValue, 'group' => '',
                'groupaction' => 'add', 'selected' => 'checked', 'chkbox0' => 1, 'export_as' => 'pdf',
            ]));
            $this->assertSame(302, $response->getStatusCode());
            $this->assertStringContainsString('choose a group', session('alert-danger'));
            $this->assertFalse($response->headers->has('Content-Disposition'));
        }
    }

    public function test_invalid_group_action_or_missing_selection_never_enters_export(): void
    {
        $query = \Mockery::mock(ExportQueryWorkflowService::class);
        $query->shouldNotReceive('searchData');
        $this->app->instance(ExportQueryWorkflowService::class, $query);
        foreach ([['groupaction' => 'invalid', 'chkbox0' => 1], ['groupaction' => 'add'], ['selected' => 'all', 'groupaction' => 'add', 'chkbox0' => 1]] as $invalid) {
            $request = $this->postRequest($invalid + ['Submit_addremove_groups' => 'groups', 'group' => 'team', 'selected' => 'checked', 'export_as' => 'pdf']);
            $response = (new ExportController)->export($request);
            $this->assertSame(302, $response->getStatusCode());
            $this->assertNotEmpty(session('alert-danger'));
        }
    }

    public function test_add_and_remove_update_membership_without_exporting(): void
    {
        config(['database.default' => 'group_action_test', 'database.connections.group_action_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        \Illuminate\Support\Facades\Schema::create('groups', function ($table) { $table->id(); $table->string('name'); });
        \Illuminate\Support\Facades\Schema::create('group_ref', function ($table) { $table->id(); $table->integer('group_id'); $table->integer('ref_id'); $table->timestamps(); });
        \Illuminate\Support\Facades\DB::table('groups')->insert(['id' => 71, 'name' => 'team']);
        $ref = new Ref;
        $ref->id = 15;
        $query = \Mockery::mock(ExportQueryWorkflowService::class);
        $query->shouldReceive('searchData')->twice()->andReturn(collect([$ref]));
        $this->app->instance(ExportQueryWorkflowService::class, $query);
        foreach (['add' => 1, 'remove' => 0] as $action => $expectedCount) {
            $response = (new ExportController)->export($this->postRequest([
                'Submit_addremove_groups' => 'groups', 'group' => 'team', 'groupaction' => $action,
                'selected' => 'checked', 'chkbox0' => 15, 'export_as' => 'pdf',
            ]));
            $this->assertSame(302, $response->getStatusCode());
            $this->assertNotEmpty(session('success'));
            $this->assertSame($expectedCount, \Illuminate\Support\Facades\DB::table('group_ref')->where('ref_id', 15)->where('group_id', 71)->count());
            $this->assertFalse($response->headers->has('Content-Disposition'));
        }
    }

    public function test_export_button_exports_even_when_shared_group_controls_are_filled(): void
    {
        $ref = new Ref;
        $ref->id = 15;
        $query = \Mockery::mock(ExportQueryWorkflowService::class);
        $query->shouldReceive('searchData')->once()->andReturn(collect([$ref]));
        $this->app->instance(ExportQueryWorkflowService::class, $query);
        $controller = new class extends ExportController {
            public function addRemoveGroupsToRef($resultArray, $group, $action) { throw new \RuntimeException('Export must not change groups'); }
            public function buildModsCollection($resultArray, $phaidraUploader, $fileId, $format) { return '<mods/>'; }
        };
        $response = $controller->export(new Request(['Submit_export' => 'export', 'group' => 'team', 'groupaction' => 'remove', 'export_as' => 'mods']));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('<mods/>', $response->getContent());
        $this->assertTrue($response->headers->has('Content-Disposition'));
    }

    public function test_empty_results_and_group_limit_return_errors_without_export(): void
    {
        config(['yarm.maximum_add_remove_groups' => 1]);
        $query = \Mockery::mock(ExportQueryWorkflowService::class);
        $query->shouldReceive('searchData')->twice()->andReturn(collect(), collect([new Ref, new Ref]));
        $this->app->instance(ExportQueryWorkflowService::class, $query);
        foreach (['select an item', 'Maximum'] as $message) {
            $response = (new ExportController)->export($this->postRequest([
                'Submit_addremove_groups' => 'groups', 'group' => 'team', 'groupaction' => 'add',
                'selected' => 'checked', 'chkbox0' => 15, 'export_as' => 'pdf',
            ]));
            $this->assertSame(302, $response->getStatusCode());
            $this->assertStringContainsString($message, session('alert-danger'));
            $this->assertFalse($response->headers->has('Content-Disposition'));
        }
    }

    public function test_out_of_scope_group_change_is_denied_before_any_membership_write(): void
    {
        \Illuminate\Support\Facades\Gate::define('update-ref', fn () => false);
        \Illuminate\Support\Facades\Gate::define('update-only-own-ref', fn () => true);
        $own = new Ref; $own->id = 15; $own->user_id = 1;
        $other = new Ref; $other->id = 16; $other->user_id = 2;
        $query = \Mockery::mock(ExportQueryWorkflowService::class);
        $query->shouldReceive('searchData')->once()->andReturn(collect([$own, $other]));
        $this->app->instance(ExportQueryWorkflowService::class, $query);
        $controller = \Mockery::mock(ExportController::class)->makePartial();
        $controller->shouldNotReceive('addRemoveGroupsToRef');
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $controller->export($this->postRequest(['Submit_addremove_groups'=>'groups',
            'group'=>'team','groupaction'=>'add','selected'=>'checked','chkbox0'=>15,'chkbox1'=>16]));
    }
}
