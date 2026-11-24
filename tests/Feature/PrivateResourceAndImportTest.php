<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PrivateResourceAndImportTest extends TestCase
{
    public function test_anonymous_viaf_requests_are_rejected_before_provider_calls(): void
    {
        $service=\Mockery::mock(\Yarm\Yarm\Services\NameAuthorityEnrichmentService::class);
        $service->shouldNotReceive('getViafCluster','getViafAutosuggest');
        $this->app->instance(\Yarm\Yarm\Services\NameAuthorityEnrichmentService::class,$service);
        $this->getJson('/viafAutoSuggest?Name=Example')->assertUnauthorized();
        $this->getJson('/viafGetDataWithId?Id=123')->assertUnauthorized();
    }

    public function test_read_only_user_cannot_consume_viaf_budget(): void
    {
        $user=(new \App\Models\User)->forceFill(['id'=>1,'enabled'=>'true']);
        $user->setRelation('roles',collect()); $this->actingAs($user);
        $this->withoutMiddleware([\Yarm\Yarm\Middleware\LoadUserRelations::class,\Yarm\Yarm\Middleware\SetUserLanguage::class]);
        foreach(['create-ref','update-ref','update-only-own-ref','update-only-group-ref'] as $ability) Gate::define($ability,fn()=>false);
        $service=\Mockery::mock(\Yarm\Yarm\Services\NameAuthorityEnrichmentService::class);
        $service->shouldNotReceive('getViafAutosuggest');
        $this->app->instance(\Yarm\Yarm\Services\NameAuthorityEnrichmentService::class,$service);
        $this->getJson('/viafAutoSuggest?Name=Example')->assertForbidden();
    }

    public function test_line_based_formats_do_not_split_words_inside_fields(): void
    {
        $service=app(\Yarm\Yarm\Services\ImportWorkflowService::class);
        $split=new \ReflectionMethod($service,'originalSourceTextToArray');
        $count=new \ReflectionMethod($service,'countRecords');
        $fixtures=[
            'BibTeX'=>"@book{a,\n title={First}\n}\n@book{b,\n title={Second}\n}\n",
            'RIS'=>"TY  - BOOK\nTI  - CITY and PARTY\nER  -\nTY  - BOOK\nTI  - Second\nER  -\n",
            'ISI'=>"PT B\nTI SCRIPT and OPTICS\nER\nPT B\nTI Second\nER\n",
            'Endnote'=>"%0 Book\n%T First\n%0 Book\n%T Second\n",
        ];
        foreach($fixtures as $format=>$text) foreach([$text,str_replace("\n","\r\n",$text)] as $input) {
            $rows=$split->invoke($service,$input,$format);
            $this->assertCount(2,$rows,$format);
            $this->assertStringContainsString($format==='RIS'?'CITY':($format==='ISI'?'SCRIPT':'First'),$rows[0]);
            $this->assertSame(2,$count->invoke($service,new Request,$input,'unused',100,$format)[0]);
        }
    }

    public function test_relation_error_responses_stop_the_save_workflow(): void
    {
        foreach(range(0,5) as $failedStage) {
            $ref=\Mockery::mock(\Yarm\Yarm\Models\Ref::class)->makePartial();$ref->id=1;
            $ref->setRelation('names',new \Illuminate\Database\Eloquent\Collection);
            $relation=\Mockery::mock();$relation->shouldReceive('detach')->once();
            $ref->shouldReceive('names')->andReturn($relation);
            $ref->shouldNotReceive('fresh');
            $error=redirect('/synthetic-error');$visited=[];$stages=[];
            foreach(range(0,5) as $stage) $stages[]=function()use($stage,$failedStage,$error,&$visited){
                $visited[]=$stage;return $stage===$failedStage?$error:true;
            };
            $result=app(\Yarm\Yarm\Services\RefSaveWorkflowService::class)->savePartsOfRef(
                new Request,$ref,1,false,fn()=>true,fn()=>true,...$stages);
            $this->assertSame($error,$result);
            $this->assertSame(range(0,$failedStage),$visited);
        }
    }

    public function test_email_search_is_admin_only_in_api_and_common_query_builder(): void
    {
        config(['database.default'=>'email_fixture','database.connections.email_fixture'=>
            ['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        $schema=\Illuminate\Support\Facades\DB::connection()->getSchemaBuilder();
        $schema->create('refs',fn($t)=>$t->id());
        $schema->create('roles',function($t){$t->id();$t->string('name');});
        $request=new Request(['field0'=>['user_email'],'search0'=>['a%'],'criterium0'=>['LIKE']]);
        $user=\Mockery::mock(\App\Models\User::class)->makePartial();$user->id=1;
        $user->shouldReceive('isAdmin')->andReturn(false);$this->actingAs($user);
        foreach([
            fn()=>app(\Yarm\Yarm\Services\ApiSearchValidation::class)->validate($request),
            fn()=>\Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController::makeCommonWheres4SearchAndListViewData(
                $request,[],\Yarm\Yarm\Models\Ref::query()),
        ] as $check){
            try{$check();$this->fail('Non-admin email lookup accepted');}
            catch(\Symfony\Component\HttpKernel\Exception\HttpException $error){$this->assertSame(403,$error->getStatusCode());}
        }
    }

    public function test_viaf_writer_is_throttled_before_provider_request_21(): void
    {
        $user=(new \App\Models\User)->forceFill(['id'=>1,'enabled'=>'true']);
        $user->setRelation('roles',collect());$this->actingAs($user);
        $this->withoutMiddleware([\Yarm\Yarm\Middleware\LoadUserRelations::class,\Yarm\Yarm\Middleware\SetUserLanguage::class]);
        Gate::define('create-ref',fn()=>true);
        $service=\Mockery::mock(\Yarm\Yarm\Services\NameAuthorityEnrichmentService::class);
        $service->shouldReceive('getViafAutosuggest')->times(20)->andReturn([]);
        $budget=\Mockery::mock(\Yarm\Yarm\Services\ViafRequestBudget::class);
        $budget->shouldReceive('clearDeferral')->times(20);
        $this->app->instance(\Yarm\Yarm\Services\NameAuthorityEnrichmentService::class,$service);
        $this->app->instance(\Yarm\Yarm\Services\ViafRequestBudget::class,$budget);
        config(['yarm-viaf.lookups_enabled'=>true]);
        foreach(range(1,20) as $attempt)$this->getJson('/viafAutoSuggest?Name=Example')->assertOk();
        $this->getJson('/viafAutoSuggest?Name=Example')->assertStatus(429)->assertHeader('Retry-After');
    }
}
