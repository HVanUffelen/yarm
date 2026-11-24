<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController;
use Yarm\Yarm\Services\SearchFormPreparationService;

class UnknownLanguageSearchTest extends TestCase
{
    private string $original;

    protected function setUp(): void
    {
        parent::setUp();$this->original=DB::getDefaultConnection();
        config(['database.connections.unknown_language_search'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('unknown_language_search');
        DB::getSchemaBuilder()->create('languages',function($t){$t->integer('id');$t->string('name');$t->string('code')->nullable();});
        DB::table('languages')->insert(['id'=>1,'name'=>'English','code'=>'eng']);
        DB::getSchemaBuilder()->create('refs',function($t){$t->integer('id');$t->string('title');$t->string('subtitle')->nullable();$t->integer('language_source_id')->nullable();$t->integer('language_target_id')->nullable();});
        foreach([[1,null,null],[2,0,1],[3,1,0],[4,1,1]] as [$id,$source,$target])DB::table('refs')->insert(['id'=>$id,'title'=>'Title '.$id,'language_source_id'=>$source,'language_target_id'=>$target]);
        foreach(['genres','keywords','statuses','types'] as $table){
            DB::getSchemaBuilder()->create($table,function($t){$t->integer('id');$t->string('name');$t->string('enabled');});
            DB::table($table)->insert(['id'=>1,'name'=>'Example','enabled'=>'true']);
        }
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->original);DB::purge('unknown_language_search');parent::tearDown();
    }

    private function search(array $fields,array $operators,array $values): array
    {
        $request=new Request(['search_in'=>'refs','field0'=>$fields,'criterium0'=>$operators,'search0'=>$values]);
        return AddWhereController::makeCommonWheres4SearchAndListViewData($request,[],DB::table('refs'))->orderBy('id')->pluck('id')->all();
    }

    public function test_search_options_include_unknown_without_creating_a_language(): void
    {
        $data=app(SearchFormPreparationService::class)->buildSearchFormData(25);
        $this->assertArrayHasKey('unknown',$data['arrayList4SelectBoxes']['language']);
        $this->assertSame(1,DB::table('languages')->count());
        $this->assertArrayNotHasKey('unknown',\Yarm\Yarm\Models\Language::listLanguages4Selectbox());
    }

    public function test_source_target_and_combined_unknown_filters_match_null_and_zero(): void
    {
        $this->assertSame([1,2],$this->search(['language_source'],['='],['unknown']));
        $this->assertSame([1,3],$this->search(['language_target'],['='],['Unknown']));
        $this->assertSame([1],$this->search(['language_source','language_target'],['=','='],['unknown','unknown']));
        $this->assertSame([2],$this->search(['language_source','title'],['=','='],['unknown','Title 2']));
        $this->assertSame([3,4],$this->search(['language_source'],['!='],['unknown']));
        $this->assertSame([2,4],$this->search(['language_target'],['NOT LIKE'],['unknown']));
        $this->assertSame([3,4],$this->search(['language_source'],['='],['English']));
    }

    public function test_existing_unknown_reference_value_is_also_searchable(): void
    {
        DB::table('languages')->insert(['id'=>9,'name'=>'Unknown','code'=>null]);
        DB::table('refs')->insert(['id'=>5,'title'=>'Explicit unknown','language_source_id'=>9,'language_target_id'=>9]);
        $this->assertSame([1,2,5],$this->search(['language_source'],['='],['unknown']));
        $this->assertSame([3,4],$this->search(['language_source'],['!='],['unknown']));
    }
}
