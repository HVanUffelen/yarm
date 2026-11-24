<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Services\ReferenceDataCache;
use Yarm\Yarm\Services\ReferenceDataCacheKey;
use Yarm\Yarm\Services\ReferenceDataResolver;

class ReferenceDataCacheIsolationTest extends TestCase
{
    private string $originalConnection;

    private const KINDS = [
        'status'=>['statuses','Imported'], 'role'=>['roles','author'],
        'language'=>['languages','eng'], 'identifier_type'=>['identifier_types','DOI'],
        'type'=>['types','Book Whole'], 'genre'=>['genres','Essays'],
        'license'=>['licenses','Public'], 'format'=>['formats','PDF'],
        'style'=>['styles','YARM'], 'user_role'=>['roles4users','guest'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default'=>'array']);
        $this->originalConnection = DB::getDefaultConnection();
        foreach (['reference_cache_a'=>3, 'reference_cache_b'=>2] as $name=>$id) {
            config(['database.connections.'.$name=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
            $connection = DB::connection($name);
            foreach (self::KINDS as $kind=>[$table,$value]) {
                $connection->getSchemaBuilder()->create($table, function ($blueprint) {
                    $blueprint->integer('id')->primary();
                    $blueprint->string('name');
                    $blueprint->string('code')->nullable();
                    $blueprint->string('slug')->nullable();
                    $blueprint->string('enabled')->default('true');
                });
                $connection->table($table)->insert(['id'=>$id,'name'=>$kind==='language'?'English':$value,'code'=>$value,'slug'=>$value]);
            }
            $connection->getSchemaBuilder()->create('groups', function ($blueprint) {
                $blueprint->integer('id')->primary(); $blueprint->string('name'); $blueprint->string('enabled');
            });
            $connection->table('groups')->insert(['id'=>$id,'name'=>'Sample','enabled'=>'true']);
        }
        DB::setDefaultConnection('reference_cache_a');
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->originalConnection);
        DB::purge('reference_cache_a');
        DB::purge('reference_cache_b');
        parent::tearDown();
    }

    public function test_switching_databases_isolates_every_lookup_and_reference_list(): void
    {
        $resolver = app(ReferenceDataResolver::class);
        foreach ([['reference_cache_a',3],['reference_cache_b',2],['reference_cache_a',3]] as [$name,$id]) {
            DB::setDefaultConnection($name);
            foreach (self::KINDS as $kind=>[$table,$value]) {
                $this->assertSame($id, $resolver->resolve($kind,$value));
            }
            foreach (ReferenceDataCache::all() as $list) {
                $this->assertSame($id, $list->first()->id);
            }
        }
        DB::setDefaultConnection('reference_cache_a');
        $this->assertSame(3,$resolver->statusId('Imported'));
    }

    public function test_same_connection_database_change_and_clear_do_not_reuse_or_clear_other_database(): void
    {
        $resolver = app(ReferenceDataResolver::class);
        $connection = DB::connection();
        $originalDatabase = $connection->getDatabaseName();
        $keyA = ReferenceDataCacheKey::for('ids.status');
        $this->assertSame(3,$resolver->statusId('Imported'));
        $connection->setDatabaseName('another-logical-database');
        $keyB = ReferenceDataCacheKey::for('ids.status');
        $this->assertNotSame($keyA,$keyB);
        // Only the private in-memory test table is changed.
        $connection->table('statuses')->update(['id'=>2]);
        $this->assertSame(2,$resolver->statusId('Imported'));
        ReferenceDataResolver::clear('status');
        $this->assertFalse(Cache::has($keyB));
        $this->assertTrue(Cache::has($keyA));
        $connection->setDatabaseName($originalDatabase);
        $this->assertSame(3,$resolver->statusId('Imported'));
    }

    public function test_clear_all_removes_legacy_and_current_entries_but_preserves_other_database_and_unrelated_cache(): void
    {
        Cache::forever('yarm.reference-data.ids.status',['imported'=>999]);
        Cache::forever('statuses_all',collect([(object)['id'=>999,'name'=>'Imported']]));
        Cache::forever('unrelated-cache','keep');
        $resolver=app(ReferenceDataResolver::class);
        $this->assertSame(3,$resolver->statusId('Imported'));
        $this->assertSame(3,ReferenceDataCache::statuses()->first()->id);
        $keyA=ReferenceDataCacheKey::for('ids.status');
        DB::setDefaultConnection('reference_cache_b');
        $this->assertSame(2,$resolver->statusId('Imported'));
        $keyB=ReferenceDataCacheKey::for('ids.status');
        ReferenceDataCache::clearAll();
        $this->assertTrue(Cache::has($keyA));
        $this->assertFalse(Cache::has($keyB));
        $this->assertFalse(Cache::has('yarm.reference-data.ids.status'));
        $this->assertFalse(Cache::has('statuses_all'));
        $this->assertSame('keep',Cache::get('unrelated-cache'));
    }
}
