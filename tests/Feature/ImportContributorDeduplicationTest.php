<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ImportController;
use Yarm\Yarm\Services\ImportProfileService;

class ImportContributorDeduplicationTest extends TestCase
{
    public function test_repeated_source_author_is_saved_once_without_losing_other_roles_or_positions(): void
    {
        $previous=DB::getDefaultConnection();
        config(['database.connections.import_contributors'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('import_contributors');
        try {
            DB::getSchemaBuilder()->create('roles',function($t){$t->id();$t->string('name');});
            DB::getSchemaBuilder()->create('names',function($t){$t->id();$t->string('name');$t->string('first_name')->nullable();$t->string('VIAF_id')->nullable();$t->timestamps();});
            DB::getSchemaBuilder()->create('name_ref',function($t){$t->id();$t->integer('name_id');$t->integer('ref_id');$t->integer('role_id');$t->integer('position');$t->timestamps();});
            DB::table('roles')->insert([['id'=>1,'name'=>'author'],['id'=>2,'name'=>'translator']]);
            $profile=\Mockery::mock(ImportProfileService::class);
            $profile->shouldReceive('profileForSource')->andReturn(['name_authority_enrichment'=>['enabled'=>false]]);
            app()->instance(ImportProfileService::class,$profile);
            $controller=app(ImportController::class);
            (new \ReflectionMethod($controller,'addNamesAndUpdateName_toImportedRef'))->invoke($controller,
                ['author'=>'Pallas, Peter Simon; Pallas, Peter Simon; Other, Person','translator'=>'Pallas, Peter Simon'],123,'ANL');
            $authors=DB::table('name_ref')->where('role_id',1)->orderBy('position')->get();
            $this->assertCount(2,$authors);
            $this->assertSame([1,2],$authors->pluck('position')->all());
            $translator=DB::table('name_ref')->where('role_id',2)->sole();
            $this->assertSame($authors[0]->name_id,$translator->name_id);
            $this->assertSame(1,$translator->position);
            $this->assertSame(2,DB::table('names')->count());
            (new \ReflectionMethod($controller,'addNamesAndUpdateName_toImportedRef'))->invoke($controller,
                ['author'=>'Macintosh, William **nameId = http://viaf.org/viaf/24783893'],124,'ANL');
            $person=DB::table('names')->where('name','Macintosh')->sole();
            $this->assertSame('William',$person->first_name);
            $this->assertSame('24783893',$person->VIAF_id);
            (new \ReflectionMethod($controller,'addNamesAndUpdateName_toImportedRef'))->invoke($controller,
                ['translator'=>'Different spelling, W. **nameId = https://viaf.org/viaf/24783893'],125,'ANL');
            $this->assertSame($person->id,DB::table('name_ref')->where('ref_id',125)->value('name_id'));
            $this->assertSame('William',DB::table('names')->where('id',$person->id)->value('first_name'));
        } finally {DB::setDefaultConnection($previous);DB::purge('import_contributors');}
    }
}
