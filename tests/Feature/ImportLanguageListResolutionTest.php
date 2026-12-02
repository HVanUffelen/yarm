<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Services\ImportRefPreparationService;

class ImportLanguageListResolutionTest extends TestCase
{
    public function test_unresolved_explicit_language_values_are_reported_without_creating_vocabulary(): void
    {
        $previous=DB::getDefaultConnection();
        config(['database.connections.language_remark_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('language_remark_test');
        try {
            DB::getSchemaBuilder()->create('languages',function($t){$t->id();$t->string('name');$t->string('code');});
            DB::getSchemaBuilder()->create('refs',function($t){$t->integer('language_target_id')->nullable();$t->integer('language_source_id')->nullable();});
            DB::getSchemaBuilder()->create('statuses',function($t){$t->id();$t->string('name');});
            DB::table('statuses')->insert(['id'=>2,'name'=>'Imported']);
            $service=app(ImportRefPreparationService::class);$method=new \ReflectionMethod($service,'fillRefImportedData');
            $ref=new \Yarm\Yarm\Models\Ref;$audit=[];
            $request=new \Illuminate\Http\Request(['languageTarget'=>'day','languageOriginal'=>'unmapped-source']);
            $args=[$request,$ref,[],&$audit];$method->invokeArgs($service,$args);
            $this->assertNull($ref->language_target_id);$this->assertNull($ref->language_source_id);
            $this->assertCount(2,$audit);
            $this->assertStringContainsString('Target language unresolved: imported value "day"',$audit[0]);
            $this->assertStringContainsString('Original language unresolved: imported value "unmapped-source"',$audit[1]);
            $this->assertStringContainsString('Please review and assign',$audit[0]);
            $this->assertSame(0,DB::table('languages')->count());
            $empty=[];$method->invokeArgs($service,[new \Illuminate\Http\Request(['languageTarget'=>'']),new \Yarm\Yarm\Models\Ref,[],&$empty]);
            $this->assertSame([],$empty);
            $multiple=[];$multiRef=new \Yarm\Yarm\Models\Ref;
            $method->invokeArgs($service,[new \Illuminate\Http\Request(['languageOriginal'=>'French; English']),$multiRef,[],&$multiple]);
            $this->assertNull($multiRef->language_source_id);
            $this->assertStringContainsString('Multiple original languages supplied: French; English',$multiple[0]);
        } finally {DB::setDefaultConnection($previous);DB::purge('language_remark_test');}
    }

    public function test_explicit_oromo_code_resolves_and_creates_only_a_controlled_hidden_language(): void
    {
        $previous=DB::getDefaultConnection();config(['database.connections.oromo_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);DB::setDefaultConnection('oromo_test');
        try{
            DB::getSchemaBuilder()->create('languages',function($t){$t->id();$t->string('name');$t->string('code');$t->string('enabled');$t->timestamps();});
            $method=new \ReflectionMethod(ImportRefPreparationService::class,'languageIdFromResolvedValue');$service=app(ImportRefPreparationService::class);
            $this->assertNull($method->invoke($service,'orm',[]));
            $id=$method->invoke($service,'orm',['auto_create_missing_languages'=>['enabled'=>true,'enabled_in_ui'=>false]]);
            $language=DB::table('languages')->find($id);$this->assertSame('Oromo',$language->name);$this->assertSame('orm',$language->code);$this->assertSame('false',$language->enabled);
            $this->assertSame($id,$method->invoke($service,'Oromo'));$this->assertSame($id,$method->invoke($service,'om'));
            $this->assertCount(1,DB::table('languages')->get());
        }finally{DB::setDefaultConnection($previous);DB::purge('oromo_test');}
    }

    public function test_exact_first_marc_language_is_not_fuzzily_resolved_as_a_similar_language(): void
    {
        $previous=DB::getDefaultConnection();
        config(['database.connections.language_list_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('language_list_test');
        try {
            DB::getSchemaBuilder()->create('languages',function($t){$t->id();$t->string('name');$t->string('code');});
            DB::table('languages')->insert([
                ['id'=>58,'name'=>'Slovak','code'=>'slo'],['id'=>59,'name'=>'Slovenian','code'=>'slv'],['id'=>20,'name'=>'English','code'=>'eng'],
            ]);
            $method=new \ReflectionMethod(ImportRefPreparationService::class,'languageIdFromResolvedValue');
            $service=app(ImportRefPreparationService::class);
            foreach(['Slovenian; English','slv; eng','Slovenian','slv'] as $value)
                $this->assertSame(59,$method->invoke($service,$value),$value);
            $this->assertSame(58,$method->invoke($service,'Slovak'));
            $this->assertSame(58,$method->invoke($service,'slo'));
        } finally { DB::setDefaultConnection($previous);DB::purge('language_list_test'); }
    }
}
