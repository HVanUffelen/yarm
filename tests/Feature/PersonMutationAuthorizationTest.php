<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;
use Yarm\Yarm\Models\Name;

class PersonMutationAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'person_write_fixture',
            'database.connections.person_write_fixture' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::connection()->getSchemaBuilder()->create('names', function (Blueprint $table) {
            $table->id();
            foreach ((new Name)->getFillable() as $field) $table->text($field)->nullable();
            $table->timestamps();
        });
        DB::table('names')->insert(['id' => 1, 'name' => 'Synthetic person', 'first_name' => 'Original',
            'VIAF_id' => '123', 'checked' => 'false']);
        $schema=DB::connection()->getSchemaBuilder();
        $schema->create('name_ref',function($t){$t->integer('name_id');$t->integer('ref_id');});
        $schema->create('refs',function($t){$t->id();$t->integer('user_id');});
        $schema->create('group_ref',function($t){$t->integer('ref_id');$t->integer('group_id');});
        $this->withoutMiddleware([\Yarm\Yarm\Middleware\LoadUserRelations::class,
            \Yarm\Yarm\Middleware\SetUserLanguage::class]);
    }

    public function test_anonymous_name_creation_and_update_are_denied_without_changes(): void
    {
        $this->postJson('/yarm/createName', ['name' => 'Injected'])->assertUnauthorized();
        $this->postJson('/yarm/updateName', ['id' => 1, 'name' => 'Changed'])->assertUnauthorized();
        $this->assertSame(1, DB::table('names')->count());
        $this->assertSame('Synthetic person', DB::table('names')->where('id', 1)->value('name'));
    }

    public function test_logged_in_reader_cannot_write_person_records(): void
    {
        $user = (new User)->forceFill(['id' => 10, 'enabled' => 'true']);
        $user->setRelation('roles', collect());
        $this->actingAs($user);
        foreach (['create-ref', 'update-ref', 'update-only-own-ref', 'update-only-group-ref'] as $ability) {
            Gate::define($ability, fn () => false);
        }
        $this->postJson('/yarm/createName', ['name' => 'Injected'])->assertForbidden();
        $this->postJson('/yarm/updateName', ['id' => 1, 'name' => 'Changed'])->assertForbidden();
        $this->assertSame('Synthetic person', DB::table('names')->where('id', 1)->value('name'));
    }

    public function test_authorized_partial_update_preserves_omitted_person_fields(): void
    {
        $user = (new User)->forceFill(['id' => 10, 'enabled' => 'true']);
        $user->setRelation('roles', collect());
        $this->actingAs($user);
        Gate::define('create-ref', fn () => true);
        $this->postJson('/yarm/updateName', ['id' => 1, 'name' => 'Renamed'])->assertOk();
        $row = DB::table('names')->where('id', 1)->first();
        $this->assertSame('Renamed', $row->name);
        $this->assertSame('Original', $row->first_name);
        $this->assertSame('123', $row->VIAF_id);
    }

    private function ownWriter(): void
    {
        $user=(new User)->forceFill(['id'=>10,'enabled'=>'true']);$user->setRelation('roles',collect());
        $this->actingAs($user);
        Gate::define('create-ref',fn()=>true);Gate::define('update-ref',fn()=>false);
        Gate::define('update-only-own-ref',fn()=>true);
    }

    public function test_shared_person_cannot_be_changed_through_update_or_create_reuse_when_any_record_is_foreign(): void
    {
        $this->ownWriter();
        DB::table('refs')->insert([['id'=>1,'user_id'=>10],['id'=>2,'user_id'=>20]]);
        DB::table('name_ref')->insert([['name_id'=>1,'ref_id'=>1],['name_id'=>1,'ref_id'=>2]]);
        $this->postJson('/yarm/updateName',['id'=>1,'name'=>'Changed'])->assertForbidden();
        $this->postJson('/yarm/createName',['name'=>'Synthetic person','first_name'=>'Original','VIAF_id'=>'Changed'])->assertForbidden();
        $this->assertSame('Synthetic person',DB::table('names')->where('id',1)->value('name'));
        $this->assertSame('123',DB::table('names')->where('id',1)->value('VIAF_id'));
    }

    public function test_shared_person_obeys_session_group_restriction_and_allows_in_scope_updates(): void
    {
        $this->ownWriter();
        DB::table('refs')->insert([['id'=>1,'user_id'=>10],['id'=>2,'user_id'=>10]]);
        DB::table('name_ref')->insert([['name_id'=>1,'ref_id'=>1],['name_id'=>1,'ref_id'=>2]]);
        DB::table('group_ref')->insert([['group_id'=>1,'ref_id'=>1],['group_id'=>2,'ref_id'=>2]]);
        $this->withSession(['restrict2usergroups'=>'1'])->postJson('/yarm/updateName',['id'=>1,'name'=>'Changed'])->assertForbidden();
        $this->assertSame('Synthetic person',DB::table('names')->where('id',1)->value('name'));
        $this->withSession(['restrict2usergroups'=>'1,2'])->postJson('/yarm/updateName',['id'=>1,'name'=>'Allowed'])->assertOk();
        $this->assertSame('Allowed',DB::table('names')->where('id',1)->value('name'));
    }
}
