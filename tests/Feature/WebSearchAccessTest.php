<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
use Yarm\Yarm\Services\SearchFormPreparationService;
use Yarm\Yarm\Services\SearchWorkflowService;

class WebSearchAccessTest extends TestCase
{
    public function test_required_login_blocks_direct_search_and_refinement_before_the_workflow_runs(): void
    {
        config(['yarm.login_obligatory' => true]);
        $workflow = \Mockery::mock(SearchWorkflowService::class);
        $workflow->shouldNotReceive('search');
        $this->app->instance(SearchWorkflowService::class, $workflow);
        $form = \Mockery::mock(SearchFormPreparationService::class);
        $form->shouldNotReceive('buildSearchFormRefineData');
        $this->app->instance(SearchFormPreparationService::class, $form);
        $this->get(route('search', ['field0' => ['title'], 'criterium0' => ['like'], 'search0' => ['']]))->assertRedirect('/home');
        $this->get(route('searchRefine'))->assertRedirect('/home');
    }

    public function test_unverified_user_is_sent_to_verification_for_search_and_refinement(): void
    {
        $user = new User;
        $user->id = 123;
        $user->enabled = 'true';
        $this->actingAs($user);
        config(['yarm.login_obligatory' => false]);
        $this->get(route('search'))->assertRedirect('/email/verify');
        $this->get(route('searchRefine'))->assertRedirect('/email/verify');
    }

    public function test_verified_user_and_optional_anonymous_access_can_reach_search(): void
    {
        $workflow = \Mockery::mock(SearchWorkflowService::class);
        $workflow->shouldReceive('search')->twice()->andReturn(response('search reached'));
        $this->app->instance(SearchWorkflowService::class, $workflow);
        config(['yarm.login_obligatory' => false]);
        $this->get(route('search'))->assertOk()->assertSee('search reached');
        config(['yarm.login_obligatory' => true]);
        $user = new User;
        $user->id = 123;
        $user->enabled = 'true';
        $user->email_verified_at = now();
        $this->actingAs($user)->get(route('search'))->assertOk();
    }

    public function test_registration_event_sends_the_first_verification_email_and_skips_verified_users(): void
    {
        Notification::fake();
        $user = new User;
        $user->email = 'registration@example.test';
        event(new Registered($user));
        Notification::assertSentTo($user, VerifyEmail::class);
        Notification::fake();
        $user->email_verified_at = now();
        event(new Registered($user));
        Notification::assertNothingSent();
    }
}
