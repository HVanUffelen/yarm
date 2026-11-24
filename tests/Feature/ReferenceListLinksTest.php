<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Yarm\Yarm\Services\ReferenceDataCache;

class ReferenceListLinksTest extends TestCase
{
    use DatabaseTransactions;

    public function test_reference_list_keeps_the_page_outside_the_route_identifier(): void
    {
        $now = now();
        $user = User::query()->forceCreate([
            'name' => 'Reference Link Tester',
            'email' => 'reference-link-tester@example.test',
            'email_verified_at' => $now,
            'password' => Hash::make('test-password'),
            'enabled' => 'true',
        ]);
        $adminRoleId = DB::table('roles4users')->where('slug', 'admin')->value('id');
        if ($adminRoleId === null) {
            $adminRoleId = DB::table('roles4users')->insertGetId([
                'slug' => 'admin',
                'role' => 'Admin',
                'permissions' => '{"admin":true}',
                'enabled' => 'true',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        DB::table('roles4user_user')->insert([
            'user_id' => $user->getKey(),
            'roles4user_id' => $adminRoleId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('options')->insert([
            'user_id' => $user->getKey(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        if (!DB::table('styles')->where('name', 'YARM')->exists()) {
            DB::table('styles')->insert([
                'name' => 'YARM',
                'enabled' => 'true',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        if (!DB::table('formats')->where('name', 'PDF')->exists()) {
            DB::table('formats')->insert([
                'name' => 'PDF',
                'enabled' => 'true',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        ReferenceDataCache::clearAll();
        $this->actingAs($user);

        $refId = DB::table('refs')->insertGetId([
            'user_id' => $user->getKey(),
            'modifier_id' => $user->getKey(),
            'type_id' => 1,
            'status_id' => 1,
            'language_target_id' => 1,
            'title' => 'Reference link regression test',
            'year' => 2026,
            'edition' => 1,
            'literature' => 'true',
            'primarytxt' => 'true',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $outputBufferLevel = ob_get_level();
        $response = $this->get('/yarm/showSelected/Own');
        while (ob_get_level() > $outputBufferLevel) {
            ob_end_clean();
        }

        $response->assertOk();
        $response->assertSee(
            route('refs.show', ['ref' => $refId, 'page' => 1]),
            escape: false,
        );
        $response->assertSee(
            route('refs.edit', ['ref' => $refId, 'page' => 1]),
            escape: false,
        );
        $response->assertDontSee("/refs/{$refId}&p1", escape: false);

        $listUrl = url('/yarm/showSelected/Own');
        $expectedBackUrl = url()->query($listUrl, ['page' => 4]);

        $detailResponse = $this->from($listUrl)->get(
            route('refs.show', ['ref' => $refId, 'page' => 4]),
        );
        $detailResponse->assertOk();
        $detailResponse->assertSee($expectedBackUrl, escape: false);

        $legacyDetailResponse = $this->from($listUrl)->get("/yarm/refs/{$refId}&p4");
        $legacyDetailResponse->assertOk();
        $legacyDetailResponse->assertSee($expectedBackUrl, escape: false);
    }
}
