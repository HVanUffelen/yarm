<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ReferenceDataCache;

class AddFormValidationRecoveryTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        ReferenceDataCache::clearRoles();
        ReferenceDataCache::clearTypes();
        parent::tearDown();
    }

    public function test_edition_validation_redirect_restores_the_add_form_without_saving(): void
    {
        $user = User::forceCreate(['name' => 'Form Tester', 'email' => 'form-'.uniqid().'@example.test',
            'email_verified_at' => now(), 'password' => 'unused', 'enabled' => 'true']);
        $this->actingAs($user);
        DB::table('options')->insert(['user_id' => $user->id, 'show_auto_completion' => 'true']);
        Gate::before(fn () => true);
        foreach (['author', 'translator', 'actor', 'composer', 'txtwriter', 'director', 'producer',
            'illustrator', 'editor', 'corporate', 'preface_postface', 'series_editor', 'contributor'] as $role) {
            if (!DB::table('roles')->where('name', $role)->exists()) {
                DB::table('roles')->insert(['name' => $role, 'enabled' => 'true']);
            }
        }
        foreach (['Book Whole', 'Article'] as $type) {
            if (!DB::table('types')->where('name', $type)->exists()) {
                DB::table('types')->insert(['name' => $type, 'enabled' => 'true']);
            }
        }
        ReferenceDataCache::clearRoles();
        ReferenceDataCache::clearTypes();
        $related = new Ref;
        $related->user_id = $user->id;
        $related->modifier_id = $user->id;
        $related->title = 'Related record';
        $related->save();
        $before = Ref::count();
        $input = ['title' => 'Retained <title>', 'subtitle' => 'Retained subtitle', 'year' => 2026,
            'edition' => '2nd edition', 'type_id' => 'Article', 'notes' => 'Retained notes',
            'primarytxt' => '1', 'author_surname' => ['First Author', 'Second Author'],
            'author_first_name' => ['Alice', 'Bob'], 'author_id' => ['', ''],
            'i_type_id' => [1, 1], 'i_value' => ['first-identifier', 'second-identifier'],
            'i_comment' => ['First comment', 'Second comment'], 'parenttr_id' => [$related->id],
            'f_comment' => ['Upload comment'], 'f_licenses' => [1]];
        $this->from('/yarm/refs/create')->post('/yarm/refs', $input)
            ->assertRedirect('/yarm/refs/create')->assertSessionHasErrors('edition');
        $response = $this->get('/yarm/refs/create')->assertOk();
        $html = $response->getContent();
        foreach (['Retained &lt;title&gt;', 'Retained subtitle', '2nd edition', 'Retained notes',
            'First Author', 'Second Author', 'Alice', 'Bob', 'first-identifier', 'second-identifier',
            'First comment', 'Second comment', 'Related record', 'Upload comment'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertMatchesRegularExpression('/value="Article"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/id="primarytxt"[^>]*checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="literature"[^>]*checked/', $html);
        $this->assertSame($before, Ref::count());
    }
}
