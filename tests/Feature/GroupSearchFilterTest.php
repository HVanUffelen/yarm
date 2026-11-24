<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController;
use Yarm\Yarm\Http\Controllers\SQLRelated\JoinController;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Ref;

class GroupSearchFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'group_search', 'database.connections.group_search' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('group_search');
        $sqlite = new \Pdo\Sqlite('sqlite::memory:');
        $sqlite->createFunction('regexp',
            fn ($pattern, $value) => preg_match('~'.str_replace('~', '\\~', $pattern).'~u', $value) === 1);
        DB::connection()->setPdo($sqlite);
        Schema::create('refs', function ($t) { $t->id(); $t->string('title'); $t->string('subtitle')->nullable(); });
        Schema::create('groups', function ($t) { $t->id(); $t->string('name'); $t->string('enabled'); });
        Schema::create('group_ref', function ($t) { $t->integer('group_id'); $t->integer('ref_id'); });
        DB::table('groups')->insert([
            ['id' => 11, 'name' => 'Alpha', 'enabled' => 'true'],
            ['id' => 22, 'name' => 'Alpha Two', 'enabled' => 'true'],
            ['id' => 33, 'name' => 'Hidden', 'enabled' => 'true'],
        ]);
        foreach ([1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Fourth'] as $id => $title) {
            DB::table('refs')->insert(compact('id', 'title'));
        }
        DB::table('group_ref')->insert([
            ['group_id' => 11, 'ref_id' => 1], ['group_id' => 22, 'ref_id' => 1],
            ['group_id' => 22, 'ref_id' => 2], ['group_id' => 33, 'ref_id' => 3],
        ]);
        $user = new User;
        $user->id = 1;
        $user->setRelation('groupsPivot', Group::whereIn('id', [11, 22])->get());
        Auth::setUser($user);
    }

    private function search(array $fields, array $operators, array $terms, array $extra = []): array
    {
        $request = new Request(['field0' => $fields, 'criterium0' => $operators,
            'search0' => $terms, 'search_in' => 'data'] + $extra);
        $request->setUserResolver(fn () => Auth::user());
        $query = JoinController::buildJoints([], $request);
        $query = AddWhereController::restrictSearchOnGroups($request, $query);
        $query = AddWhereController::makeCommonWheres4SearchAndListViewData($request, [], $query);
        return $query->select('refs.id')->distinct()->orderBy('refs.id')->pluck('refs.id')->all();
    }

    public function test_equal_and_unknown_group_names_do_not_throw_or_expand_accessible_groups(): void
    {
        $this->assertSame([1], $this->search(['selectOngroup'], ['='], ['Alpha']));
        $this->assertSame([], $this->search(['selectOngroup'], ['='], ['Missing']));
        $this->assertSame([], $this->search(['selectOngroup'], ['='], ['Hidden']));
    }

    public function test_contains_and_negative_group_filters_handle_multiple_memberships(): void
    {
        $this->assertSame([1, 2], $this->search(['selectOngroup'], ['LIKE'], ['Alpha']));
        $this->assertSame([1, 2], $this->search(['selectOngroup'], ['RLIKE'], ['^Alpha']));
        $this->assertSame([2, 3, 4], $this->search(['selectOngroup'], ['!='], ['Alpha']));
        $this->assertSame([3, 4], $this->search(['selectOngroup'], ['NOT LIKE'], ['Alpha']));
    }

    public function test_group_filters_keep_following_title_criteria_at_the_correct_index(): void
    {
        $this->assertSame([2], $this->search(['selectOngroup', 'title'], ['LIKE', '='], ['Alpha', 'Second']));
        $this->assertSame([1], $this->search(['title', 'selectOngroup'], ['=', '='], ['First', 'Alpha']));
        $this->assertSame([1], $this->search(['selectOngroup', 'selectOngroup'], ['=', '='], ['Alpha', 'Alpha Two']));
    }

    public function test_sidebar_group_restrictions_are_combined_with_group_criteria(): void
    {
        $this->assertSame([2], $this->search(['selectOngroup'], ['!='], ['Alpha'], ['show_GroupRecords' => [22]]));
        $this->assertSame([1], $this->search(['selectOngroup'], ['='], ['Alpha Two'], ['show_GroupRecords' => 11]));
    }
}
