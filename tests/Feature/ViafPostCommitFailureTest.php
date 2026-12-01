<?php
namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Services\LockedJsonState;
use Yarm\Yarm\Services\ViafDeferred;
use Yarm\Yarm\Services\ViafNameRetryService;
use Yarm\Yarm\Services\ViafRequestBudget;

class ViafPostCommitFailureTest extends TestCase
{
    public function test_unwritable_optional_retry_state_does_not_interrupt_committed_import_finalization(): void
    {
        $previous=DB::getDefaultConnection();
        config(['database.connections.viaf_commit_failure'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''],
            'yarm-viaf.backlog'=>'/unwritable/name-retries.json']);
        DB::setDefaultConnection('viaf_commit_failure');
        try {
            DB::getSchemaBuilder()->create('names',function($t){$t->id();$t->string('name');});
            $store=\Mockery::mock(LockedJsonState::class);
            $store->shouldReceive('update')->once()->with('/unwritable/name-retries.json',\Mockery::type('callable'))
                ->andThrow(new \RuntimeException('Cannot lock VIAF state'));
            $service=new ViafNameRetryService($store,new ViafRequestBudget($store));
            Log::shouldReceive('warning')->once()->with('VIAF retry task could not be saved after database commit.',
                \Mockery::on(fn($context)=>$context['name_id']===1&&$context['error']==='Cannot lock VIAF state'));
            $finalized=false;
            DB::transaction(function()use($service,&$finalized){
                DB::table('names')->insert(['id'=>1,'name'=>'Committed contributor']);
                $service->defer(Name::find(1),false,new ViafDeferred(time()+300,'Provider unavailable'));
                DB::afterCommit(function()use(&$finalized){$finalized=true;});
            });
            $this->assertTrue($finalized);
            $this->assertSame('Committed contributor',DB::table('names')->where('id',1)->value('name'));
            $this->assertSame(0,DB::connection()->transactionLevel());
        } finally {DB::setDefaultConnection($previous);DB::purge('viaf_commit_failure');}
    }
}
