<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BrowserReadBoundaryTest extends TestCase
{
    public function test_required_login_blocks_alternate_read_endpoints_before_queries(): void
    {
        config(['yarm.login_obligatory' => true]);
        foreach (['/autocomplete?query=Test', '/refSearch?q=Test', '/containerSearch?query=Test',
            '/yarm/getName?id=1', '/yarm/getNamesData?id=1', '/yarm/citationFetchSelected_data/all',
            '/yarm/export?selected=checked&chkbox0=1&export_as=json'] as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
        $this->get('/yarm/export?selected=checked&chkbox0=1')->assertRedirect(route('login'));
    }

    public function test_group_mutation_get_is_rejected_even_on_optional_login_sites(): void
    {
        config(['yarm.login_obligatory' => false]);
        $this->getJson('/yarm/export?Submit_addremove_groups=groups&group=team&groupaction=add&selected=checked&chkbox0=1')
            ->assertStatus(405);
        $this->postJson('/yarm/export', ['Submit_addremove_groups'=>'groups'])->assertForbidden();
    }

    public function test_public_person_endpoints_omit_private_columns_and_optional_access_remains_available(): void
    {
        config(['yarm.login_obligatory'=>false, 'database.default'=>'browser_read_fixture',
            'database.connections.browser_read_fixture'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::connection()->getSchemaBuilder()->create('names', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('first_name'); $t->text('alternative_names')->nullable();
            $t->string('VIAF_id')->nullable(); $t->string('WIKIDATA_id')->nullable();
            $t->text('address'); $t->text('hidden_xLink');
        });
        DB::table('names')->insert(['id'=>1,'name'=>'Synthetic','first_name'=>'Person',
            'address'=>'PRIVATE_ADDRESS','hidden_xLink'=>'PRIVATE_LINK']);
        $this->getJson('/autocomplete?query=Synthetic')->assertOk()->assertJsonPath('0.name','Synthetic')
            ->assertDontSee('PRIVATE_ADDRESS')->assertDontSee('PRIVATE_LINK');
        $this->getJson('/yarm/getName?id=1')->assertOk()->assertJsonPath('name','Synthetic')
            ->assertDontSee('PRIVATE_ADDRESS')->assertDontSee('PRIVATE_LINK');
    }

    public function test_reference_and_container_suggestions_do_not_leak_unchecked_records_through_or_conditions(): void
    {
        config(['yarm.login_obligatory'=>false, 'database.default'=>'suggestion_fixture',
            'database.connections.suggestion_fixture'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        $schema = DB::connection()->getSchemaBuilder();
        $schema->create('refs', function (Blueprint $t) {
            $t->id(); $t->integer('status_id');
            foreach (['title','orig_title','publisher','year','primarytxt','literature','container','type_id'] as $field) $t->text($field)->nullable();
        });
        $schema->create('roles', function (Blueprint $t) {$t->id();$t->string('name');$t->string('enabled');});
        $schema->create('names', function (Blueprint $t) {$t->id();$t->string('name');$t->string('first_name');});
        $schema->create('name_ref', function (Blueprint $t) {
            $t->integer('name_id');$t->integer('ref_id');$t->integer('role_id');$t->integer('position');
        });
        DB::table('roles')->insert(['id'=>1,'name'=>'author','enabled'=>'true']);
        DB::table('refs')->insert([
            ['id'=>1,'status_id'=>1,'title'=>'Synthetic visible','orig_title'=>'Public','container'=>'Visible collection'],
            ['id'=>2,'status_id'=>2,'title'=>'Synthetic hidden','orig_title'=>'SECRET_OR_MATCH','container'=>'Secret collection'],
        ]);
        $resolver = \Mockery::mock(\Yarm\Yarm\Services\ReferenceDataResolver::class);
        $resolver->shouldReceive('statusId')->with('Checked')->andReturn(1);
        $this->app->instance(\Yarm\Yarm\Services\ReferenceDataResolver::class, $resolver);
        $this->getJson('/refSearch?q=Synthetic')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id',1);
        $this->getJson('/refSearch?q=SECRET_OR_MATCH')->assertOk()->assertExactJson([]);
        $this->getJson('/containerSearch?type=Book%20Whole&query=SECRET_OR_MATCH')->assertOk()->assertExactJson([]);
        $this->getJson('/containerSearch?query=Secret')->assertOk()->assertExactJson([]);
    }
}
