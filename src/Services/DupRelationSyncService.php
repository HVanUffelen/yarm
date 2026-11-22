<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\Storage;
use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Models\Child_parent;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Identifier;
use Yarm\Yarm\Models\Ref;

class DupRelationSyncService
{
    public function syncWithOtherRef($ref, $ref2Id)
    {
        $fileSync = $this->syncFilesWithOtherRef($ref->id, $ref2Id);
        if ($fileSync !== true) {
            return $fileSync;
        }

        $identifierSync = $this->syncIdentifiersWithOtherRef($ref->id, $ref2Id);
        if ($identifierSync !== true) {
            return $identifierSync;
        }

        $parentSync = $this->syncParentWithOtherRef($ref->id, $ref2Id);
        if ($parentSync !== true) {
            return $parentSync;
        }

        $translationSync = $this->childTrWithOtherRef($ref->id, $ref2Id);
        if ($translationSync !== true) {
            return $translationSync;
        }

        $publicationSync = $this->childPubWithOtherRef($ref->id, $ref2Id);
        if ($publicationSync !== true) {
            return $publicationSync;
        }

        $adaptSync = $this->childAdaptWithOtherRef($ref->id, $ref2Id);
        if ($adaptSync !== true) {
            return $adaptSync;
        }

        return true;
    }

    public function syncParentWithOtherRef($refId, $ref2Id)
    {
        $ref2Children = Child_parent::getChildren($ref2Id);
        $ref1Children = Child_parent::getChildren($refId);

        try {
            $ref1Hashes = [];
            $success = true;
            foreach ($ref1Children as $ref1Child) {
                $ref1Hashes[] = $ref1Child->child_tr_id . $ref1Child->child_pub_id . $ref1Child->child_adapt_id;
            }
            foreach ($ref2Children as $ref2Child) {
                if (!in_array(($ref2Child->child_tr_id . $ref2Child->child_pub_id . $ref2Child->child_adapt_id), $ref1Hashes)) {
                    $ref2Child->parent_id = $refId;
                    $success = $ref2Child->update(['parent_id' => $refId]);
                }
            }
            return $success;
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage() . ' saving parent_child');
        }
    }

    public function childTrWithOtherRef($refId, $ref2Id)
    {
        $ref2ChildParents = Child_parent::getTrParent($ref2Id);
        $ref1ChildParents = Child_parent::getTrParent($refId);

        try {
            $ref1Hashes = [];
            $success = true;
            foreach ($ref1ChildParents as $ref1Child) {
                $ref1Hashes[] = $ref1Child->parent_id . $ref1Child->child_pub_id . $ref1Child->child_adapt_id;
            }
            foreach ($ref2ChildParents as $ref2Child) {
                if (!in_array(($ref2Child->parent_id . $ref2Child->child_pub_id . $ref2Child->child_adapt_id), $ref1Hashes)) {
                    $ref2Child->child_tr_id = $refId;
                    $success = $ref2Child->update(['child_tr_id' => $refId]);
                }
            }
            return $success;
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage() . ' saving parent_child tr');
        }
    }

    public function childPubWithOtherRef($refId, $ref2Id)
    {
        $ref2ChildParents = Child_parent::getPubParent($ref2Id);
        $ref1ChildParents = Child_parent::getPubParent($refId);

        try {
            $ref1Hashes = [];
            $success = true;
            foreach ($ref1ChildParents as $ref1Child) {
                $ref1Hashes[] = $ref1Child->chil_tr_id . $ref1Child->parent_id . $ref1Child->child_adapt_id;
            }
            foreach ($ref2ChildParents as $ref2Child) {
                if (!in_array(($ref2Child->child_tr_id . $ref2Child->parent_id . $ref2Child->child_adapt_id), $ref1Hashes)) {
                    $ref2Child->child_pub_id = $refId;
                    $success = $ref2Child->update(['child_pub_id' => $refId]);
                }
            }
            return $success;
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage() . ' saving parent_child pub');
        }
    }

    public function childAdaptWithOtherRef($refId, $ref2Id)
    {
        $ref2ChildParents = Child_parent::getAdaptParent($ref2Id);
        $ref1ChildParents = Child_parent::getAdaptParent($refId);

        try {
            $ref1Hashes = [];
            $success = true;
            foreach ($ref1ChildParents as $ref1Child) {
                $ref1Hashes[] = $ref1Child->child_tr_id . $ref1Child->child_pub_id . $ref1Child->parent_id;
            }
            foreach ($ref2ChildParents as $ref2Child) {
                if (!in_array(($ref2Child->child_tr_id . $ref2Child->child_pub_id . $ref2Child->parent_id), $ref1Hashes)) {
                    $ref2Child->child_adapt_id = $refId;
                    $success = $ref2Child->update(['child_adapt_id' => $refId]);
                }
            }
            return $success;
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage() . ' saving parent_child adapt');
        }
    }

    public function syncIdentifiersWithOtherRef($refId, $ref2Id)
    {
        $ref2Identifiers = Identifier::getIdentifiers($ref2Id);
        $ref1Identifiers = Identifier::getIdentifiers($refId);

        try {
            $success = true;
            if ($ref1Identifiers != $ref2Identifiers) {
                foreach ($ref2Identifiers as $identifier2) {
                    $identifier2->ref_id = $refId;
                    $identifier2->timestamps = true;
                    if (count($ref1Identifiers) > 0) {
                        foreach ($ref1Identifiers as $identifier1) {
                            if ($identifier1->value != $identifier2->value) {
                                $success = $identifier2->save();
                            }
                        }
                    } else {
                        $success = $identifier2->save();
                    }
                }
            }
            return $success;
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage() . 'saving identifier');
        }
    }

    public function syncFilesWithOtherRef($refId, $ref2Id)
    {
        $ref2Files = File::getFiles($ref2Id);
        $ref1Files = File::getFiles($refId);
        $ref1Hashes = [];

        try {
            $success = true;
            foreach ($ref1Files as $ref1File) {
                $ref1Hashes[] = md5_file(FileController::getUploadsStoragePath($ref1File->name));
            }
            foreach ($ref2Files as $ref2File) {
                if (is_array($ref1Hashes) && !(in_array((md5_file(FileController::getUploadsStoragePath($ref2File->name))), $ref1Hashes))) {
                    $ref2File->ref_id = $refId;
                    $oldName = $ref2File->name;

                    $keepPath = ['LICTxtDocs', 'LICDocs'];
                    $pathInfo = pathinfo($ref2File->name);
                    $path = ($pathInfo['dirname'] != '.' && in_array($pathInfo['dirname'], $keepPath)) ? $pathInfo['dirname'] . '/' : '';
                    $ref = Ref::find($ref2File->ref_id);
                    $name = '';

                    $authorRoleId = app(ReferenceDataResolver::class)->roleId('author');
                    if (!empty($ref->names()->wherePivot('role_id', '=', $authorRoleId)->first())) {
                        $name = $ref->names()->wherePivot('role_id', '=', $authorRoleId)->first()->name;
                    }

                    $ref2File->name = $path . FileController::createFilename($name, $ref2File->ref_id, $ref2File->id, $pathInfo['extension']);
                    FileController::checkIfDirectoryAlreadyExists($ref2File->name);
                    FileController::uploadsStorage()->move(FileController::getUploadsPath($oldName), FileController::getUploadsPath($ref2File->name));
                    $success = $ref2File->save();
                } else {
                    FileController::deleteFileInTableAndStorage($ref2File);
                }
            }
            return $success;
        } catch (\Throwable $e) {
            return back()->with('alert-danger', $e->getMessage());
        }
    }
}
