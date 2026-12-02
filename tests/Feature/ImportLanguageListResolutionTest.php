<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Services\ImportRefPreparationService;

class ImportLanguageListResolutionTest extends TestCase
{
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
