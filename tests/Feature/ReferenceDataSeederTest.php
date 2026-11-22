<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Models\Statuse;
use Yarm\Yarm\Support\SeedsReferenceData;

class ReferenceDataSeederTest extends TestCase
{
    private string $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = DB::getDefaultConnection();
        config()->set('database.connections.reference_seeder_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('reference_seeder_test');
        DB::setDefaultConnection('reference_seeder_test');

        $this->createTables();
    }

    protected function tearDown(): void
    {
        DB::disconnect('reference_seeder_test');
        DB::setDefaultConnection($this->originalConnection);
        DB::purge('reference_seeder_test');

        parent::tearDown();
    }

    public function test_types_seeder_uses_webpage_and_preserves_existing_website(): void
    {
        require_once __DIR__.'/../../src/database/seeders/TypesSeeder.php';
        $seeder = new \Database\Seeders\TypesSeeder;
        Model::unguarded(fn () => $seeder->run());
        $this->assertSame(1, DB::table('types')->where('name', 'Webpage')->count());
        $this->assertSame(0, DB::table('types')->where('name', 'Website')->count());
        DB::table('types')->where('name','Webpage')->update(['name'=>'Website','enabled'=>'false']);
        $id = DB::table('types')->where('name','Website')->value('id');
        Model::unguarded(fn () => $seeder->run());
        $this->assertSame(0, DB::table('types')->where('name', 'Webpage')->count());
        $this->assertSame($id, DB::table('types')->where('name','Website')->value('id'));
        $this->assertSame('false', DB::table('types')->where('id',$id)->value('enabled'));
    }

    public function test_existing_reference_rows_keep_their_ids_and_local_attributes(): void
    {
        $seeder = new TestReferenceDataSeeder();

        $language = Language::query()->create([
            'name' => 'Local English label',
            'code' => 'ENG',
            'enabled' => 'false',
        ]);
        $status = Statuse::query()->create([
            'name' => 'checked',
            'enabled' => 'false',
        ]);

        $resolvedLanguage = $seeder->add(Language::class, [
            'name' => 'English',
            'code' => 'eng',
            'enabled' => 'true',
        ]);
        $resolvedStatus = $seeder->add(Statuse::class, [
            'name' => 'Checked',
            'enabled' => 'true',
        ]);

        $this->assertSame($language->id, $resolvedLanguage->id);
        $this->assertSame('Local English label', $resolvedLanguage->name);
        $this->assertSame('false', $resolvedLanguage->enabled);
        $this->assertSame($status->id, $resolvedStatus->id);
        $this->assertSame('false', $resolvedStatus->enabled);
        $this->assertSame(1, Language::query()->count());
        $this->assertSame(1, Statuse::query()->count());
    }

    public function test_languages_use_one_reference_row_per_iso_language(): void
    {
        $seeder = new TestReferenceDataSeeder();

        $dutch = $seeder->add(Language::class, ['name' => 'Dutch', 'code' => 'dut', 'enabled' => 'true']);
        $papiamento = $seeder->add(Language::class, ['name' => 'Papiamento', 'code' => 'pap', 'enabled' => 'false']);

        $this->assertSame(2, Language::query()->count());
        $this->assertSame($dutch->id, $seeder->add(Language::class, [
            'name' => ' Dutch ',
            'code' => ' DUT ',
            'enabled' => 'true',
        ])->id);
        $this->assertSame($papiamento->id, $seeder->add(Language::class, [
            'name' => ' Papiamento ',
            'code' => ' PAP ',
            'enabled' => 'true',
        ])->id);
    }

    public function test_each_reference_data_kind_uses_its_stable_identity(): void
    {
        $seeder = new TestReferenceDataSeeder();

        $all = $seeder->add(Language::class, [
            'name' => 'All',
            'code' => '',
            'enabled' => 'false',
        ]);
        $this->assertSame($all->id, $seeder->add(Language::class, [
            'name' => ' all ',
            'code' => '',
            'enabled' => 'true',
        ])->id);

        $guest = $seeder->add(Roles4user::class, [
            'role' => 'Guest',
            'slug' => 'guest',
            'permissions' => '{}',
        ]);
        $this->assertSame($guest->id, $seeder->add(Roles4user::class, [
            'role' => 'Locally renamed guest',
            'slug' => ' GUEST ',
            'permissions' => '{"changed":true}',
        ])->id);

        $vienna = $seeder->add(Place::class, [
            'name' => 'Vienna',
            'country' => 'Austria',
            'longitude' => '16.37',
            'latitude' => '48.21',
        ]);
        $this->assertSame($vienna->id, $seeder->add(Place::class, [
            'name' => ' vienna ',
            'country' => ' AUSTRIA ',
            'longitude' => '99',
            'latitude' => '99',
        ])->id);

        $this->assertSame(1, Language::query()->count());
        $this->assertSame(1, Roles4user::query()->count());
        $this->assertSame(1, Place::query()->count());
    }

    public function test_seed_sources_have_unique_semantic_keys_and_no_unconditional_creates(): void
    {
        $directory = dirname(__DIR__, 2).'/src/database/seeders';
        $files = glob($directory.'/*Seeder.php') ?: [];

        foreach ($files as $file) {
            $source = (string) file_get_contents($file);
            $this->assertStringNotContainsString('::create([', $source, basename($file));
        }

        $languageSource = (string) file_get_contents($directory.'/LanguagesSeeder.php');
        preg_match_all("/\['name'\\s*=>\\s*'([^']*)',\\s*'code'\\s*=>\\s*'([^']*)'/", $languageSource, $languageMatches, PREG_SET_ORDER);
        $languageKeys = array_map(
            static fn (array $match): string => mb_strtolower(trim($match[2])).'|'.mb_strtolower(trim($match[1])),
            $languageMatches
        );
        $this->assertSame($languageKeys, array_values(array_unique($languageKeys)));

        $genreSource = (string) file_get_contents($directory.'/GenresSeeder.php');
        preg_match_all("/'name'\\s*=>\\s*'([^']*)'/", $genreSource, $genreMatches);
        $genres = array_map(
            static fn (string $name): string => mb_strtolower(trim($name)),
            $genreMatches[1]
        );
        $this->assertSame($genres, array_values(array_unique($genres)));
    }

    public function test_the_complete_reference_data_seed_can_run_twice_without_creating_rows(): void
    {
        $directory = dirname(__DIR__, 2).'/src/database/seeders';
        $seederNames = [
            'UserRolesSeeder',
            'IdentifierTypesSeeder',
            'LanguagesSeeder',
            'StatusesSeeder',
            'StylesSeeder',
            'TypesSeeder',
            'FormatsSeeder',
            'GenresSeeder',
            'GroupsSeeder',
            'RolesSeeder',
            'PlacesSeeder',
            'LicensesSeeder',
        ];

        foreach ($seederNames as $seederName) {
            require_once $directory.'/'.$seederName.'.php';
        }

        $runSeeders = function () use ($seederNames): void {
            Model::unguarded(function () use ($seederNames): void {
                foreach ($seederNames as $seederName) {
                    $class = 'Database\\Seeders\\'.$seederName;
                    (new $class())->run();
                }
            });
        };

        $runSeeders();
        $firstCounts = $this->referenceTableCounts();
        $runSeeders();

        $duplicatePlaces = DB::table('places')
            ->selectRaw('name, country, COUNT(*) AS row_count')
            ->groupBy('name', 'country')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->map(fn ($row): array => (array) $row)
            ->all();
        $this->assertSame(
            $firstCounts,
            $this->referenceTableCounts(),
            json_encode($duplicatePlaces, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        $this->assertSame(1, Statuse::query()->where('name', 'Updated by importer')->count());
        $this->assertSame(1, Language::query()->where('code', 'eng')->count());
        $this->assertSame(1, Language::query()->where('code', 'hbs')->count());
        $this->assertSame(1, Language::query()->where('code', 'dut')->count());
        $this->assertSame(1, Language::query()->where('code', 'pap')->count());
    }

    private function createTables(): void
    {
        Schema::create('languages', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->string('enabled')->default('true');
            $table->timestamps();
        });
        Schema::create('statuses', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('enabled')->default('true');
            $table->timestamps();
        });
        Schema::create('roles4users', function (Blueprint $table): void {
            $table->id();
            $table->string('role')->nullable();
            $table->string('slug')->nullable();
            $table->text('permissions')->nullable();
            $table->timestamps();
        });
        Schema::create('places', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('country')->nullable();
            $table->string('longitude')->nullable();
            $table->string('latitude')->nullable();
            $table->timestamps();
        });

        foreach (['identifier_types', 'groups', 'roles', 'types'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->string('enabled')->default('true');
                $table->timestamps();
            });
        }
        foreach (['formats', 'styles'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->string('enabled')->default('true');
                $table->string('order')->nullable();
                $table->timestamps();
            });
        }
        Schema::create('genres', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('enabled')->default('true');
            $table->integer('dwcode')->nullable();
            $table->timestamps();
        });
        Schema::create('licenses', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('link')->nullable();
            $table->string('enabled')->default('true');
            $table->timestamps();
        });
    }

    private function referenceTableCounts(): array
    {
        $tables = [
            'roles4users',
            'identifier_types',
            'languages',
            'statuses',
            'styles',
            'types',
            'formats',
            'genres',
            'groups',
            'roles',
            'places',
            'licenses',
        ];

        return collect($tables)
            ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])
            ->all();
    }
}

class TestReferenceDataSeeder extends Seeder
{
    use SeedsReferenceData;

    public function add(string $modelClass, array $attributes): Model
    {
        return Model::unguarded(fn (): Model => $this->firstOrCreate($modelClass, $attributes));
    }
}
