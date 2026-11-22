<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\SQLRelated\SortController;
use Yarm\Yarm\Middleware\SetUserLanguage;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Identifier;
use Yarm\Yarm\Services\ReferenceDataResolver;

class ReferenceDataResolverTest extends TestCase
{
    private string $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = DB::getDefaultConnection();
        config()->set('database.connections.reference_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('reference_test');
        DB::setDefaultConnection('reference_test');
        Cache::clear();
        ReferenceDataResolver::clear();

        $this->createReferenceTables();
        $this->insertNoncanonicalReferenceData();
    }

    protected function tearDown(): void
    {
        ReferenceDataResolver::clear();
        DB::disconnect('reference_test');
        DB::setDefaultConnection($this->originalConnection);
        DB::purge('reference_test');

        parent::tearDown();
    }

    public function test_it_resolves_every_supported_semantic_key_without_assuming_ids_or_insertion_order(): void
    {
        $resolver = app(ReferenceDataResolver::class);

        $this->assertSame(101, $resolver->statusId('Checked'));
        $this->assertSame(205, $resolver->roleId('author'));
        $this->assertSame(9901, $resolver->languageId('eng'));
        $this->assertSame(19, $resolver->languageId('dut'));
        $this->assertSame(19, $resolver->languageId('Dutch'));
        $this->assertSame(51, $resolver->languageId('pap'));
        $this->assertSame(51, $resolver->languageId('Papiamento'));
        $this->assertSame(51, $resolver->languageId('Papiamentu'));
        $this->assertSame(51, $resolver->languageId('Papiamento (Aruba)'));
        $this->assertSame(51, $resolver->languageId('Papiamentu (Curaçao/Bonaire)'));
        $this->assertSame(7201, $resolver->identifierTypeId('DOI'));
        $this->assertSame(8801, $resolver->typeId('Book Chapter'));
        $this->assertSame(6401, $resolver->genreId('Poetry'));
        $this->assertSame(5301, $resolver->licenseId('All rights reserved'));
        $this->assertSame(4201, $resolver->formatId('PDF'));
        $this->assertSame(3101, $resolver->styleId('YARM'));
        $this->assertSame(2701, $resolver->userRoleId('guest'));
        $this->assertSame(205, $resolver->roleId('AUTHOR'));

        $this->assertSame(77, $resolver->statusId(77));
        $this->assertSame(78, $resolver->statusId('78'));
    }

    public function test_web_type_aliases_preserve_existing_ids_and_prefer_exact_names(): void
    {
        $resolver = app(ReferenceDataResolver::class);
        foreach (['Webpage', 'Website'] as $name) {
            DB::table('types')->whereIn('name', ['Webpage', 'Website'])->delete();
            DB::table('types')->insert(['id'=>8831, 'name'=>$name]);
            ReferenceDataResolver::clear('type');
            $this->assertSame(8831, $resolver->typeId('Webpage'));
            $this->assertSame(8831, $resolver->typeId('Website'));
            $this->assertSame(8831, $resolver->resolve('type', 'WEBPAGE'));
        }
        DB::table('types')->insert(['id'=>8832, 'name'=>'Webpage']);
        ReferenceDataResolver::clear('type');
        $this->assertSame(8832, $resolver->typeId('Webpage'));
        $this->assertSame(8831, $resolver->typeId('Website'));
        $this->assertNull($resolver->typeId('Unknown web type'));
    }

    public function test_model_defaults_and_identifier_display_use_resolved_ids(): void
    {
        $identifier = new Identifier();
        $file = new File();

        $this->assertSame(7101, $identifier->identifier_type_id);
        $this->assertSame(5301, $identifier->license_id);
        $this->assertSame(5301, $file->license_id);

        $method = new ReflectionMethod(Identifier::class, 'getDataInfoRecord');
        $result = $method->invoke(null, collect([
            [
                'id' => 1,
                'identifier_type_id' => 7301,
                'license_id' => 5301,
                'value' => 'https://example.test/item',
                'comment' => '',
            ],
            [
                'id' => 2,
                'identifier_type_id' => 7201,
                'license_id' => 5301,
                'value' => '10.1234/example',
                'comment' => '',
            ],
        ]), [[
            'id' => 5301,
            'name' => 'All rights reserved',
        ]]);

        $this->assertSame('https://example.test/item', $result['Links'][0]['Value'][0]);
        $this->assertSame('10.1234/example', $result['Identifiers'][1]['Value'][0]);
    }

    public function test_retired_regional_labels_resolve_after_database_consolidation(): void
    {
        DB::table('languages')->whereIn('id', [100, 108])->delete();
        DB::table('languages')->where('id', 51)->update(['name' => 'Papiamento']);
        ReferenceDataResolver::clear('language');

        $resolver = app(ReferenceDataResolver::class);

        $this->assertSame(19, $resolver->languageId('Dutch (Suriname)'));
        $this->assertSame(51, $resolver->languageId('Papiamento (Aruba)'));
        $this->assertSame(51, $resolver->languageId('Papiamentu'));
        $this->assertSame(51, $resolver->languageId('Papiamentu (Curaçao/Bonaire)'));
    }

    public function test_contributor_sort_uses_the_resolved_role_id(): void
    {
        $query = SortController::addSortCriteria(
            DB::table('refs'),
            [],
            'Search',
            'author'
        );

        $this->assertContains(205, $query->getBindings());
        $this->assertStringContainsString('name_ref.role_id = ?', $query->toSql());
    }

    public function test_language_middleware_resolves_the_default_code_without_a_canonical_id(): void
    {
        config()->set('yarm.default_language', 'eng');
        Auth::shouldReceive('id')->once()->andReturn(42);
        Auth::shouldReceive('user')->once()->andReturn((object) [
            'options' => (object) ['language' => null],
        ]);

        $middleware = new SetUserLanguage(app(ReferenceDataResolver::class));
        $response = $middleware->handle(Request::create('/'), static fn () => response('ok'));

        $this->assertSame('ok', $response->getContent());
        $this->assertSame('en', App::currentLocale());
    }

    private function createReferenceTables(): void
    {
        foreach (['statuses', 'roles', 'identifier_types', 'types', 'genres', 'licenses', 'formats', 'styles'] as $table) {
            Schema::create($table, function (Blueprint $blueprint): void {
                $blueprint->unsignedBigInteger('id')->primary();
                $blueprint->string('name');
                $blueprint->string('enabled')->default('true');
            });
        }

        Schema::create('refs', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->string('title')->nullable();
        });

        Schema::create('languages', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->string('name');
            $table->string('code');
        });
        Schema::create('roles4users', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->string('slug');
        });
    }

    private function insertNoncanonicalReferenceData(): void
    {
        DB::table('statuses')->insert([['id' => 9901, 'name' => 'Denied'], ['id' => 101, 'name' => 'Checked']]);
        DB::table('roles')->insert([['id' => 305, 'name' => 'translator'], ['id' => 205, 'name' => 'author']]);
        DB::table('languages')->insert([
            ['id' => 9901, 'name' => 'English', 'code' => 'eng'],
            ['id' => 19, 'name' => 'Dutch', 'code' => 'dut'],
            ['id' => 108, 'name' => 'Dutch (Suriname)', 'code' => 'dut'],
            ['id' => 51, 'name' => 'Papiamento (Aruba)', 'code' => 'pap'],
            ['id' => 100, 'name' => 'Papiamentu (Curaçao/Bonaire)', 'code' => 'pap'],
        ]);
        DB::table('identifier_types')->insert([
            ['id' => 7301, 'name' => 'url'],
            ['id' => 7201, 'name' => 'DOI'],
            ['id' => 7101, 'name' => 'PID'],
            ['id' => 7401, 'name' => 'PID-TEI XML'],
            ['id' => 7501, 'name' => 'urn'],
        ]);
        DB::table('types')->insert([['id' => 8901, 'name' => 'Book Whole'], ['id' => 8801, 'name' => 'Book Chapter']]);
        DB::table('genres')->insert(['id' => 6401, 'name' => 'Poetry']);
        DB::table('licenses')->insert(['id' => 5301, 'name' => 'All rights reserved']);
        DB::table('formats')->insert(['id' => 4201, 'name' => 'PDF']);
        DB::table('styles')->insert(['id' => 3101, 'name' => 'YARM']);
        DB::table('roles4users')->insert(['id' => 2701, 'slug' => 'guest']);
    }
}
