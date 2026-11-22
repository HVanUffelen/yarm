<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Yarm;
use Yarm\Yarm\Support\SeedsReferenceData;

class UserRolesSeeder extends Seeder
{
    use SeedsReferenceData;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $admin = $this->firstOrCreate(Yarm\Yarm\Models\Roles4user::class, [
            'role' => 'Admin',
            'slug' => 'admin',
            'permissions' => json_encode([
                'admin' => true,
            ])
        ]);

        $author_all = $this->firstOrCreate(Yarm\Yarm\Models\Roles4user::class, [
            'role' => 'Author/Editor (all records)',
            'slug' => 'author_all',
            'permissions' => json_encode([
                'create-ref' => true,
                'edit-ref' => true,
                'delete-ref' => true,
                'update-ref' => true,
                'export-ref' => true,
                'import-ref' => true,
                'download-file' => true,
                'upload-file' => true,
                'show-imported-record' => true,
                'show-yarm--files' => true,
                'show-selected-records' => true,
                'modify-own-options' => true,
                'full-layout' => true,
                'make-comments' => true
            ])
        ]);

        $author_own = $this->firstOrCreate(Yarm\Yarm\Models\Roles4user::class, [
            'role' => 'Author/Editor (own records)',
            'slug' => 'author_own',
            'permissions' => json_encode([
                'create-ref' => true,
                'edit-only-own-ref' => true,
                'update-only-own-ref' => true,
                'delete-only-own-ref' => true,
                'export-ref' => true,
                'import-ref' => true,
                'download-file' => true,
                'upload-file' => true,
                'show-yarm-files' => true,
                'show-imported-record' => true,
                'modify-own-options' => true,
                'full-layout' => true,
                'make-comments' => true
            ])
        ]);

        $author_group = $this->firstOrCreate(Yarm\Yarm\Models\Roles4user::class, [
            'role' => 'Author/Editor (group records)',
            'slug' => 'author_group',
            'permissions' => json_encode([
                'create-ref' => true,
                'edit-only-group-ref' => true,
                'delete-only-group-ref' => true,
                'update-only-group-ref' => true,
                'export-ref' => true,
                'import-ref' => true,
                'download-file' => true,
                'upload-file' => true,
                'edit-names' => true,
                'show-imported-record' => true,
                'show-yarm-files' => true,
                'modify-own-options' => true,
                'full-layout' => true,
                'make-comments' => true
            ])
        ]);

        $editor_all = $this->firstOrCreate(Yarm\Yarm\Models\Roles4user::class, [
            'role' => 'Editor (all records)',
            'slug' => 'editor_all',
            'permissions' => json_encode([
                'edit-ref' => true,
                'update-ref' => true,
                'delete-ref' => true,
                'export-ref' => true,
                'upload-file' => true,
                'show-yarm-files' => true,
                'modify-own-options' => true,
                'full-layout' => true,
                'make-comments' => true
            ])
        ]);

        $editor_own = $this->firstOrCreate(Yarm\Yarm\Models\Roles4user::class, [
            'role' => 'Editor (own records)',
            'slug' => 'editor_own',
            'permissions' => json_encode([
                'edit-only-own-ref' => true,
                'update-only-own-ref' => true,
                'delete-only-own-ref' => true,
                'export-ref' => true,
                'download-file' => true,
                'upload-file' => true,
                'show-yarm-files' => true,
                'modify-own-options' => true,
                'full-layout' => true,
                'make-comments' => true
            ])
        ]);

        $editor_group = $this->firstOrCreate(Yarm\Yarm\Models\Roles4user::class, [
            'role' => 'Editor (group records)',
            'slug' => 'editor_group',
            'permissions' => json_encode([
                'export-ref' => true,
                'edit-only-group-ref' => true,
                'delete-only-group-ref' => true,
                'update-only-group-ref' => true,
                'download-file' => true,
                'upload-file' => true,
                'show-yarm-files' => true,
                'modify-own-options' => true,
                'full-layout' => true,
                'make-comments' => true
            ])
        ]);

        $website = $this->firstOrCreate(Yarm\Yarm\Models\Roles4user::class, [
            'role' => 'Guest',
            'slug' => 'guest',
            'permissions' => json_encode([
                'export-ref' => false,
                'full-layout' => true,
                'make-comments' => true
            ])
        ]);

        $website = $this->firstOrCreate(Yarm\Yarm\Models\Roles4user::class, [
            'role' => 'Website',
            'slug' => 'website',
            'permissions' => json_encode([
                'export-ref' => true,
            ])
        ]);
    }
}
