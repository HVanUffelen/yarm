<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Services\ApiRefPreparationService;
use Yarm\Yarm\Services\RefWritePreparationService;

class RefWritePreparationServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_empty_name_rows_are_ignored_when_a_reference_is_saved(): void
    {
        $ref = $this->createRef();
        $role = Role::firstOrCreate(['name' => 'author'], ['enabled' => 'true']);
        $nameCount = Name::count();

        app(RefWritePreparationService::class)->addNamesAndUpdateNameRef(
            Request::create('/', 'POST', [
                'author_surname' => ['', '   '],
                'author_first_name' => ['', "\t"],
                'author_id' => ['', null],
            ]),
            $ref->id
        );

        $this->assertSame($nameCount, Name::count());
        $this->assertDatabaseMissing('name_ref', [
            'ref_id' => $ref->id,
            'role_id' => $role->id,
        ]);
    }

    public function test_valid_rows_after_an_empty_row_are_saved_with_contiguous_positions(): void
    {
        $ref = $this->createRef();
        $role = Role::firstOrCreate(['name' => 'author'], ['enabled' => 'true']);

        app(RefWritePreparationService::class)->addNamesAndUpdateNameRef(
            Request::create('/', 'POST', [
                'author_surname' => ['', 'Example'],
                'author_first_name' => ['', 'Alice'],
                'author_id' => ['', ''],
            ]),
            $ref->id
        );

        $name = Name::where('name', 'Example')->where('first_name', 'Alice')->firstOrFail();
        $this->assertDatabaseHas('name_ref', [
            'ref_id' => $ref->id,
            'name_id' => $name->id,
            'role_id' => $role->id,
            'position' => 1,
        ]);
    }

    public function test_selected_name_id_is_preserved_when_visible_fields_are_empty(): void
    {
        $ref = $this->createRef();
        $role = Role::firstOrCreate(['name' => 'author'], ['enabled' => 'true']);
        $name = Name::create([
            'name' => 'Existing',
            'first_name' => 'Person',
            'checked' => 'false',
        ]);

        app(RefWritePreparationService::class)->addNamesAndUpdateNameRef(
            Request::create('/', 'POST', [
                'author_surname' => [''],
                'author_first_name' => [''],
                'author_id' => [$name->id],
            ]),
            $ref->id
        );

        $this->assertDatabaseHas('name_ref', [
            'ref_id' => $ref->id,
            'name_id' => $name->id,
            'role_id' => $role->id,
            'position' => 1,
        ]);
    }

    public function test_api_reference_save_also_skips_empty_name_rows(): void
    {
        $ref = $this->createRef();
        $role = Role::firstOrCreate(['name' => 'author'], ['enabled' => 'true']);
        $nameCount = Name::count();

        $result = app(ApiRefPreparationService::class)->addNamesAndUpdateNameRef(
            Request::create('/', 'POST', [
                'relNames' => [
                    'author' => [
                        ['name' => '', 'first_name' => ''],
                        ['name' => 'API Example', 'first_name' => 'Alice'],
                    ],
                ],
            ]),
            $ref->id
        );

        $this->assertTrue($result);
        $this->assertSame($nameCount + 1, Name::count());
        $name = Name::where('name', 'API Example')->where('first_name', 'Alice')->firstOrFail();
        $this->assertDatabaseHas('name_ref', [
            'ref_id' => $ref->id,
            'name_id' => $name->id,
            'role_id' => $role->id,
            'position' => 1,
        ]);
    }

    private function createRef(): Ref
    {
        $ref = new Ref();
        $ref->user_id = 1;
        $ref->modifier_id = 1;
        $ref->save();

        return $ref;
    }
}
