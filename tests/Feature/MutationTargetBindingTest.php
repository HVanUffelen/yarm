<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ReferenceDataResolver;
use Yarm\Yarm\Services\RefRelationPersistenceService;
use Yarm\Yarm\Services\DupMergeWorkflowService;

class MutationTargetBindingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'target_fixture', 'database.connections.target_fixture' =>
            ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        $schema = DB::connection()->getSchemaBuilder();
        $schema->create('refs', function (Blueprint $t) { $t->id(); $t->integer('user_id'); $t->string('title'); $t->timestamps(); });
        $schema->create('identifiers', function (Blueprint $t) {
            $t->id(); $t->integer('ref_id'); $t->integer('identifier_type_id'); $t->text('value');
            $t->text('comment'); $t->integer('file_id'); $t->integer('license_id'); $t->timestamps();
        });
        DB::table('refs')->insert([['id'=>1,'user_id'=>1,'title'=>'Own'], ['id'=>2,'user_id'=>2,'title'=>'Other'], ['id'=>3,'user_id'=>1,'title'=>'Copy']]);
        DB::table('identifiers')->insert(['id'=>1,'ref_id'=>2,'identifier_type_id'=>1,'value'=>'FOREIGN', 'comment'=>'','file_id'=>0,'license_id'=>1]);
        $resolver = Mockery::mock(ReferenceDataResolver::class);
        $resolver->shouldReceive('identifierTypeId', 'licenseId')->andReturn(1);
        $this->app->instance(ReferenceDataResolver::class, $resolver);
    }

    public function test_identifier_write_uses_authorized_destination_not_submitted_id(): void
    {
        $request = new Request(['id'=>2,'i_value'=>['OWN'],'i_type_id'=>[1],
            'i_comment'=>[''],'i_file_id'=>[0],'i_license_id'=>[1]]);
        app(RefRelationPersistenceService::class)->storeOrDeleteIdentifiers($request, 1);
        $this->assertSame('FOREIGN', DB::table('identifiers')->where('ref_id',2)->value('value'));
        $this->assertSame('OWN', DB::table('identifiers')->where('ref_id',1)->value('value'));
    }

    public function test_copy_without_identifiers_leaves_source_identifiers_unchanged(): void
    {
        app(RefRelationPersistenceService::class)->storeOrDeleteIdentifiers(new Request(['id'=>2]), 3);
        $this->assertSame('FOREIGN', DB::table('identifiers')->where('ref_id',2)->value('value'));
        $this->assertSame(0, DB::table('identifiers')->where('ref_id',3)->count());
    }

    public function test_merge_checks_both_records_before_any_mutating_callback(): void
    {
        $checks = [];
        $noMutation = function () { $this->fail('No mutation may occur for an out-of-scope merge.'); };
        try {
            app(DupMergeWorkflowService::class)->update(1, new Request(['_ref2_id'=>2]),
                fn () => Ref::find(1),
                function ($ref) use (&$checks) { $checks[]=$ref->id; return $ref->user_id === 1; },
                $noMutation,$noMutation,$noMutation,$noMutation,$noMutation,$noMutation,$noMutation,$noMutation);
            $this->fail('An out-of-scope merge must be denied.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame([1,2], $checks);
        $this->assertSame('FOREIGN', DB::table('identifiers')->where('ref_id',2)->value('value'));
    }

    public function test_save_workflow_binds_identifier_cleanup_to_new_copy_id(): void
    {
        $ref = Mockery::mock(Ref::class)->makePartial();
        $ref->id = 3;
        $ref->setRelation('names', new \Illuminate\Database\Eloquent\Collection);
        $relation = Mockery::mock();
        $relation->shouldReceive('detach')->once();
        $ref->shouldReceive('names')->andReturn($relation);
        $index = Mockery::mock(\Yarm\Yarm\Contracts\SearchIndex::class);
        $index->shouldReceive('available')->andReturn(false);
        $this->app->instance(\Yarm\Yarm\Contracts\SearchIndex::class, $index);
        $noop = fn () => true;
        $result = app(\Yarm\Yarm\Services\RefSaveWorkflowService::class)->savePartsOfRef(
            new Request(['id'=>2]), $ref, 2, false,
            $noop,$noop,$noop,$noop,$noop,$noop,$noop,
            function ($request, $destination) {
                $this->assertSame(3, $destination);
                return app(RefRelationPersistenceService::class)->storeOrDeleteIdentifiers($request, $destination);
            });
        $this->assertTrue($result[0]);
        $this->assertSame('FOREIGN', DB::table('identifiers')->where('ref_id',2)->value('value'));
    }
}
