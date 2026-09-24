<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\AutocompleteController;
use Yarm\Yarm\Http\Controllers\DupController;
use Yarm\Yarm\Http\Controllers\KeywordController;
use Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController;
use Yarm\Yarm\Http\Controllers\SQLRelated\SortController;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Support\DatabaseCompatibility;

class DatabaseCompatibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_portable_queries_and_column_metadata_work_on_the_configured_database(): void
    {
        $now = now();
        $nameId = DB::table('names')->insertGetId([
            'name' => 'Example',
            'first_name' => 'Alice',
            'checked' => 'false',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $record = [
            'user_id' => 1,
            'modifier_id' => 1,
            'type_id' => 1,
            'status_id' => 1,
            'language_target_id' => 1,
            'title' => 'Database compatibility',
            'container' => 'Compatibility journal',
            'year' => 2026,
            'edition' => 1,
            'literature' => 'true',
            'primarytxt' => 'true',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $firstRefId = DB::table('refs')->insertGetId($record);
        $secondRefId = DB::table('refs')->insertGetId($record);
        $authorRoleId = (int) DB::table('roles')->where('name', 'author')->value('id');

        DB::table('name_ref')->insert([
            'name_id' => $nameId,
            'ref_id' => $firstRefId,
            'role_id' => $authorRoleId,
            'position' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $autocomplete = (new AutocompleteController())->nameSearchSlim(
            Request::create('/nameSearchSlim', 'GET', ['query' => 'Example, Alice'])
        )->getData(true);

        $this->assertSame($nameId, $autocomplete[0]['id'] ?? null);
        $this->assertCount(1, KeywordController::findKeywordInNames('Example, Alice'));

        $nameSearch = AddWhereController::makeCommonWheres4SearchAndListViewData([
            'search_in' => 'refs',
            'field0' => ['author'],
            'search0' => ['Example, Alice'],
            'criterium0' => ['LIKE'],
        ], Role::roles(), Ref::query())->get();
        $this->assertTrue($nameSearch->contains('id', $firstRefId));

        $createdRef = new Ref();
        $createdRef->forceFill(array_merge($record, [
            'title' => 'Created through Eloquent',
        ]));
        $createdRef->save();
        $this->assertDatabaseHas('refs', [
            'id' => $createdRef->id,
            'title' => 'Created through Eloquent',
        ]);

        $sorted = SortController::addSortCriteria(Ref::query(), [], 'Export', 'author')->get();
        $this->assertTrue($sorted->contains('id', $firstRefId));

        $duplicates = DupController::scopeToQuickDuplicates(Ref::query())->get();
        $this->assertTrue($duplicates->contains('id', $firstRefId));
        $this->assertTrue($duplicates->contains('id', $secondRefId));

        DB::table('refs')->where('id', $firstRefId)->update(['no_dups' => (string) $secondRefId]);
        $duplicates = DupController::scopeToQuickDuplicates(Ref::query())->get();
        $this->assertFalse($duplicates->contains('id', $firstRefId));

        $autocompleteColumn = collect(DatabaseCompatibility::columns('options'))
            ->firstWhere('Field', 'show_auto_completion');

        $this->assertSame("enum('true','false')", $autocompleteColumn->Type ?? null);
    }
}
