<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Services\ReferenceDataResolver;

class StoredFileAccessSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([\Yarm\Yarm\Middleware\LoadUserRelations::class,
            \Yarm\Yarm\Middleware\SetUserLanguage::class]);
        config(['database.default' => 'stored_file_security', 'database.connections.stored_file_security' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ], 'yarm.storage_disk' => 'stored_file_security', 'yarm.uploads_disk' => 'stored_file_security',
            'yarm.uploads_root' => 'uploads']);
        Storage::fake('stored_file_security');
        Schema::create('refs', function (Blueprint $t) {
            $t->id(); $t->integer('user_id'); $t->integer('status_id'); $t->text('notes')->nullable(); $t->string('year')->nullable();
        });
        Schema::create('files', function (Blueprint $t) {
            $t->id(); $t->integer('ref_id'); $t->string('name'); $t->integer('license_id'); $t->string('comment');
        });
        Schema::create('groups', function (Blueprint $t) { $t->id(); $t->string('enabled'); $t->string('name')->default('Other'); });
        Schema::create('group_ref', function (Blueprint $t) { $t->integer('ref_id'); $t->integer('group_id'); });
        Schema::create('group_user', function (Blueprint $t) { $t->integer('user_id'); $t->integer('group_id'); });
        DB::table('groups')->insert([['id' => 10, 'enabled' => 'true'], ['id' => 20, 'enabled' => 'true']]);
        DB::table('group_user')->insert([['user_id' => 1, 'group_id' => 10], ['user_id' => 2, 'group_id' => 10],
            ['user_id' => 3, 'group_id' => 20]]);
        foreach ([1 => 1, 2 => 2, 3 => 3] as $id => $owner) {
            DB::table('refs')->insert(['id' => $id, 'user_id' => $owner, 'status_id' => 1]);
            DB::table('group_ref')->insert(['ref_id' => $id, 'group_id' => $id === 3 ? 20 : 10]);
            DB::table('files')->insert(['id' => $id, 'ref_id' => $id, 'name' => "record-$id.png",
                'license_id' => 2, 'comment' => 'Cover']);
            Storage::disk('stored_file_security')->put("uploads/record-$id.png", $this->png());
        }
        Storage::disk('stored_file_security')->put('uploads/unregistered.txt', 'UNREGISTERED_SECRET');
        $resolver = \Mockery::mock(ReferenceDataResolver::class);
        $resolver->shouldReceive('licenseId')->with('All rights reserved')->andReturn(1);
        $resolver->shouldReceive('statusId')->with('Checked')->andReturn(1);
        $this->app->instance(ReferenceDataResolver::class, $resolver);
        $this->login('own');
    }

    private function login(string $scope): void
    {
        $user = (new User)->forceFill(['id' => 1, 'enabled' => 'true']);
        $role = match ($scope) { 'website' => 'Website', 'all' => 'Editor (all records)', default => 'Editor' };
        $user->setRelation('roles', collect([(new Roles4user)->forceFill(['role' => $role])]));
        $user->setRelation('groupsPivot', Group::where('id', 10)->get());
        $user->setRelation('options', null);
        $this->actingAs($user);
        Gate::define('download-file', fn () => true);
        Gate::define('edit-ref', fn () => $scope === 'all');
        Gate::define('edit-only-own-ref', fn () => $scope === 'own');
        Gate::define('edit-only-group-ref', fn () => $scope === 'group');
    }

    private function endpoint(string $action, string $name): string
    {
        return '/'.strtolower(config('yarm.sys_name')).'/'.$action.'?'.http_build_query([
            $action === 'downloadFile' ? 'name' : 'filename' => $name,
        ]);
    }

    public function test_guest_citation_uses_thumbnail_and_hides_unchecked_cover(): void
    {
        auth()->forgetGuards();
        config(['yarm.public_cover_min_age_years'=>'140']);
        DB::table('refs')->where('id',1)->update(['year'=>1800]);
        $ref=\Yarm\Yarm\Models\Ref::findOrFail(1);
        $this->assertNotNull($cover=$ref->pictureCover());
        $this->assertSame($this->endpoint('thumbnail','record-1.png'),$cover->citationCoverUrl());
        // This installation's routes require a website session. Verify guest
        // URL selection above and delivery through that public session below.
        $this->login('website');
        $this->get($cover->citationCoverUrl())->assertOk();
        $this->getJson($this->endpoint('image','record-1.png'))->assertForbidden();
        DB::table('refs')->where('id',1)->update(['status_id'=>2]);
        $this->assertNull($ref->fresh()->pictureCover());
        $this->getJson($cover->citationCoverUrl())->assertNotFound();
        $this->login('own');
        $internal=$ref->fresh()->pictureCover();
        $this->assertNotNull($internal);
        $this->assertSame($this->endpoint('image','record-1.png'),$internal->citationCoverUrl());
    }

    public function test_own_record_download_cannot_read_another_owners_file(): void
    {
        $this->get($this->endpoint('downloadFile', 'record-1.png'))->assertOk();
        $this->getJson($this->endpoint('downloadFile', 'record-2.png'))->assertForbidden();
    }

    public function test_group_download_requires_owner_and_record_group_access(): void
    {
        $this->login('group');
        $this->get($this->endpoint('downloadFile', 'record-2.png'))->assertOk();
        $this->getJson($this->endpoint('downloadFile', 'record-3.png'))->assertForbidden();
        DB::table('group_ref')->where('ref_id', 3)->update(['group_id' => 10]);
        $this->getJson($this->endpoint('downloadFile', 'record-3.png'))->assertForbidden();
    }

    public function test_website_download_requires_checked_record_and_session_group(): void
    {
        $this->login('website');
        DB::table('files')->update(['comment' => 'transcription']);
        $this->withSession(['restrict2usergroups' => '10'])->get($this->endpoint('downloadFile', 'record-1.png'))->assertOk();
        $this->getJson($this->endpoint('downloadFile', 'record-3.png'))->assertForbidden();
        DB::table('refs')->where('id', 1)->update(['status_id' => 2]);
        $this->getJson($this->endpoint('downloadFile', 'record-1.png'))->assertForbidden();
    }

    public function test_unregistered_and_orphaned_downloads_are_denied(): void
    {
        $this->getJson($this->endpoint('downloadFile', 'unregistered.txt'))->assertForbidden()->assertDontSee('UNREGISTERED_SECRET');
        DB::table('files')->where('id', 1)->update(['ref_id' => 999]);
        $this->getJson($this->endpoint('downloadFile', 'record-1.png'))->assertForbidden();
    }

    public function test_full_images_enforce_record_access_and_reject_unregistered_content(): void
    {
        $this->get($this->endpoint('image', 'record-1.png'))->assertOk();
        $this->getJson($this->endpoint('image', 'record-2.png'))->assertForbidden();
        $this->getJson($this->endpoint('image', 'unregistered.txt'))->assertForbidden()->assertDontSee('UNREGISTERED_SECRET');
    }

    public function test_thumbnails_cannot_cross_record_scope(): void
    {
        $this->get($this->endpoint('thumbnail', 'record-1.png'))->assertOk();
        $this->getJson($this->endpoint('thumbnail', 'record-2.png'))->assertNotFound();
    }

    public function test_restricted_cover_is_hidden_from_website_selection_and_thumbnail_but_available_internally(): void
    {
        DB::table('files')->where('id', 1)->update(['license_id' => 1]);
        $ref = \Yarm\Yarm\Models\Ref::findOrFail(1);
        $this->assertSame(1, $ref->pictureCover()->id);
        $this->get($this->endpoint('thumbnail', 'record-1.png'))->assertOk();

        $this->login('website');
        $this->assertNull($ref->pictureCover());
        $this->getJson($this->endpoint('thumbnail', 'record-1.png'))->assertNotFound();

        DB::table('files')->where('id', 1)->update(['license_id' => 0]);
        $this->getJson($this->endpoint('thumbnail', 'record-1.png'))->assertNotFound();

        DB::table('files')->where('id', 1)->update(['license_id' => 2]);
        $ref->unsetRelation('files');
        $this->assertNull($ref->pictureCover());
        $this->getJson($this->endpoint('thumbnail', 'record-1.png'))->assertNotFound();
        $this->getJson($this->endpoint('image', 'record-1.png'))->assertForbidden();
        $this->getJson($this->endpoint('downloadFile', 'record-1.png'))->assertForbidden();
    }

    public function test_public_selection_hides_every_cover_regardless_of_rights(): void
    {
        $this->login('website');
        $ref = \Yarm\Yarm\Models\Ref::findOrFail(1);
        $restricted = (new \Yarm\Yarm\Models\File)->forceFill([
            'id' => 10, 'name' => 'restricted.jpg', 'comment' => 'Cover', 'license_id' => null,
        ]);
        $allowed = (new \Yarm\Yarm\Models\File)->forceFill([
            'id' => 11, 'name' => 'allowed.jpg', 'comment' => 'Cover', 'license_id' => 2,
        ]);
        $ref->setRelation('files', collect([$restricted]));
        $this->assertNull($ref->pictureCover());
        $ref->setRelation('files', collect([$restricted, $allowed]));
        $this->assertNull($ref->pictureCover());

        auth()->logout();
        $ref->setRelation('files', collect([$restricted]));
        $this->assertNull($ref->pictureCover());
    }

    public function test_a_note_link_cannot_publish_a_registered_cover_for_website_users(): void
    {
        $this->login('website');
        DB::table('refs')->where('id', 1)->update(['notes' => '[image]('.$this->endpoint('image', 'record-1.png').')']);
        $this->getJson($this->endpoint('image', 'record-1.png'))->assertForbidden();
        $file = \Yarm\Yarm\Models\File::findOrFail(1);
        $this->assertFalse(\Yarm\Yarm\Models\File::isVisibleToWebsite($file));
        $this->assertCount(0, \Yarm\Yarm\Models\File::getWebsiteVisibleFiles(1));
    }

    public function test_tieck_exception_allows_thumbnails_and_published_note_images_but_not_downloads(): void
    {
        config(['presentation.profiles.tieck.enabled' => true, 'presentation.profiles.tieck.group' => 'Tieck']);
        DB::table('groups')->where('id', 10)->update(['name' => 'Tieck']);
        // Make record 2 a non-Tieck control even though it has the same owner visibility.
        DB::table('group_ref')->where('ref_id', 2)->delete();
        DB::table('files')->where('id', 1)->update(['license_id' => 1]);
        $this->login('website');
        $ref = \Yarm\Yarm\Models\Ref::findOrFail(1);
        $this->assertSame(1, $ref->pictureCover()->id);
        $this->get($this->endpoint('thumbnail', 'record-1.png'))->assertOk();
        $this->getJson($this->endpoint('thumbnail', 'record-2.png'))->assertNotFound();
        $this->getJson($this->endpoint('image', 'record-1.png'))->assertForbidden();
        DB::table('refs')->where('id', 1)->update(['notes' => '[image]('.$this->endpoint('image', 'record-1.png').')']);
        $this->get($this->endpoint('image', 'record-1.png'))->assertOk();
        $this->getJson($this->endpoint('downloadFile', 'record-1.png'))->assertForbidden();
        config(['presentation.profiles.tieck.enabled' => false]);
        $this->getJson($this->endpoint('thumbnail', 'record-1.png'))->assertNotFound();
        $this->getJson($this->endpoint('image', 'record-1.png'))->assertForbidden();
    }

    public function test_opt_in_publication_age_allows_only_old_cover_thumbnails(): void
    {
        $this->login('website');
        $cutoff = (int) date('Y') - 140;
        config(['yarm.public_cover_min_age_years' => '140']);
        DB::table('refs')->where('id', 1)->update(['year' => (string) $cutoff,
            'notes' => '[image]('.$this->endpoint('image', 'record-1.png').')']);
        DB::table('files')->where('id', 1)->update(['license_id' => 1]);
        $this->assertSame(1, \Yarm\Yarm\Models\Ref::findOrFail(1)->pictureCover()->id);
        $this->get($this->endpoint('thumbnail', 'record-1.png'))->assertOk();
        $this->getJson($this->endpoint('image', 'record-1.png'))->assertForbidden();
        $this->getJson($this->endpoint('downloadFile', 'record-1.png'))->assertForbidden();
        DB::table('refs')->where('id', 1)->update(['year' => (string) ($cutoff + 1)]);
        $this->assertNull(\Yarm\Yarm\Models\Ref::findOrFail(1)->pictureCover());
        $this->getJson($this->endpoint('thumbnail', 'record-1.png'))->assertNotFound();
        DB::table('refs')->where('id', 1)->update(['year' => (string) $cutoff]);
        DB::table('files')->where('id', 1)->update(['comment' => 'Cover [internal-only]']);
        $this->getJson($this->endpoint('thumbnail', 'record-1.png'))->assertNotFound();
    }

    public function test_unset_invalid_or_unknown_age_evidence_does_not_publish_covers(): void
    {
        $this->login('website');
        DB::table('refs')->where('id', 1)->update(['year' => '1800']);
        foreach ([null, '', 0, '0', '-1', 'invalid', true, '140junk'] as $setting) {
            config(['yarm.public_cover_min_age_years' => $setting]);
            $this->assertNull(\Yarm\Yarm\Models\Ref::findOrFail(1)->pictureCover());
            $this->getJson($this->endpoint('thumbnail', 'record-1.png'))->assertNotFound();
        }
        config(['yarm.public_cover_min_age_years' => 140]);
        foreach ([null, '', '0', 'unknown', '1800-2000'] as $year) {
            DB::table('refs')->where('id', 1)->update(['year' => $year]);
            $this->getJson($this->endpoint('thumbnail', 'record-1.png'))->assertNotFound();
        }
    }

    public function test_thumbnail_rejects_excessive_dimensions_before_decoding(): void
    {
        $png = substr_replace($this->png(), pack('N', 20000).pack('N', 20000), 16, 8);
        $this->assertSame(20000, getimagesizefromstring($png)[0]);
        Storage::disk('stored_file_security')->put('uploads/record-1.png', $png);
        $this->getJson($this->endpoint('thumbnail', 'record-1.png'))->assertNotFound();
    }

    public function test_thumbnail_rejects_excessive_file_size_before_reading_contents(): void
    {
        Storage::disk('stored_file_security')->put('uploads/record-1.png', str_repeat('x', 8 * 1024 * 1024 + 1));
        $this->getJson($this->endpoint('thumbnail', 'record-1.png'))->assertNotFound();
    }

    public function test_all_record_editor_retains_access_but_session_restriction_applies(): void
    {
        $this->login('all');
        $this->get($this->endpoint('downloadFile', 'record-3.png'))->assertOk();
        $this->withSession(['restrict2usergroups' => '10'])->getJson($this->endpoint('downloadFile', 'record-3.png'))->assertForbidden();
    }

    public function test_note_images_follow_the_visibility_of_the_publishing_record(): void
    {
        $path = 'note-image.png';
        Storage::disk('stored_file_security')->put('uploads/'.$path, $this->png());
        DB::table('refs')->where('id', 2)->update(['notes' => '[image]('.$this->endpoint('image', $path).')']);
        $this->getJson($this->endpoint('image', $path))->assertForbidden();
        DB::table('refs')->where('id', 1)->update(['notes' => '[image]('.$this->endpoint('image', $path).')']);
        $this->get($this->endpoint('image', $path))->assertOk();
    }

    public function test_note_link_cannot_publish_another_records_registered_file(): void
    {
        DB::table('refs')->where('id', 1)->update(['notes' => '[image]('.$this->endpoint('image', 'record-3.png').')']);
        $this->getJson($this->endpoint('image', 'record-3.png'))->assertForbidden();
    }

    public function test_preview_does_not_serve_non_image_file_contents(): void
    {
        Storage::disk('stored_file_security')->put('uploads/record-1.png', 'PRIVATE_DOCUMENT_SENTINEL');
        $this->getJson($this->endpoint('image', 'record-1.png'))->assertNotFound()->assertDontSee('PRIVATE_DOCUMENT_SENTINEL');
    }

    public function test_malformed_preview_paths_are_rejected_before_file_access(): void
    {
        foreach (['image', 'thumbnail'] as $action) {
            foreach (['../record-1.png', 'folder/../record-1.png', '/record-1.png', 'file:///record-1.png'] as $path) {
                $this->getJson($this->endpoint($action, $path))->assertUnprocessable();
            }
        }
    }

    public function test_revoked_group_membership_stops_the_next_download(): void
    {
        $this->login('group');
        $this->get($this->endpoint('downloadFile', 'record-2.png'))->assertOk();
        DB::table('group_user')->where('user_id', 2)->delete();
        $this->getJson($this->endpoint('downloadFile', 'record-2.png'))->assertForbidden();
    }

    public function test_malformed_group_restriction_fails_closed(): void
    {
        $this->login('all');
        $this->withSession(['restrict2usergroups' => 'not-a-group'])->getJson($this->endpoint('downloadFile', 'record-1.png'))->assertForbidden();
    }

    public function test_authorized_responses_are_not_reused_from_browser_cache(): void
    {
        foreach (['downloadFile', 'image', 'thumbnail'] as $action) {
            $response = $this->get($this->endpoint($action, 'record-1.png'))->assertOk();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
        }
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(2, 2);
        ob_start(); imagepng($image); $data = ob_get_clean(); imagedestroy($image);
        return $data;
    }
}
