<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yarm\Yarm\Http\Controllers\IdentifierController;
use Yarm\Yarm\Http\Controllers\KeywordController;
use Yarm\Yarm\Models\Identifier;
use Yarm\Yarm\Models\Keyword;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Name_ref;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;

class ApiRefPreparationService
{
    public function mergeRelNamesForPatch(Request $request, $refOrId): array
    {
        $incomingRelNames = $request->input('relNames');
        if (!is_array($incomingRelNames)) {
            return [];
        }

        $ref = $refOrId;
        if (is_numeric($refOrId)) {
            $ref = Ref::with('names')->find($refOrId);
        }

        if ($ref === null) {
            return [];
        }

        $rolesById = Role::pluck('name', 'id')->all();
        $mergedRelNames = [];

        foreach ($rolesById as $roleName) {
            $mergedRelNames[$roleName] = [];
        }

        foreach ($ref->names ?? [] as $name) {
            $roleId = $name->pivot->role_id ?? null;
            $roleName = $rolesById[$roleId] ?? null;

            if ($roleName === null) {
                continue;
            }

            $mergedRelNames[$roleName][] = [
                'id' => $name->id,
                'name' => $name->name,
                'first_name' => $name->first_name,
            ];
        }

        foreach ($incomingRelNames as $roleName => $names) {
            $mergedRelNames[$roleName] = is_array($names) ? array_values($names) : [];
        }

        return $mergedRelNames;
    }

    public function mergeRelIdentifiersForPatch(Request $request, $refOrId): array
    {
        $incomingRelIdentifiers = $request->input('relIdentifiers');
        if (!is_array($incomingRelIdentifiers)) {
            return [];
        }

        $ref = $refOrId;
        if (is_numeric($refOrId)) {
            $ref = Ref::with('identifiers')->find($refOrId);
        }

        if ($ref === null) {
            return [];
        }

        $mergedRelIdentifiers = [];
        $seen = [];

        foreach ($ref->identifiers ?? [] as $identifier) {
            $normalizedIdentifier = [
                'identifier_type_id' => $identifier->identifier_type_id,
                'value' => $identifier->value,
                'comment' => $identifier->comment ?? '',
                'license_id' => $identifier->license_id,
                'file_id' => $identifier->file_id ?? 0,
            ];

            $key = $this->identifierPatchMergeKey($normalizedIdentifier);
            $seen[$key] = true;
            $mergedRelIdentifiers[] = $normalizedIdentifier;
        }

        foreach ($incomingRelIdentifiers as $identifier) {
            if (!is_array($identifier)) {
                continue;
            }

            $normalizedIdentifier = [
                'identifier_type_id' => $identifier['identifier_type_id'] ?? null,
                'value' => $identifier['value'] ?? null,
                'comment' => $identifier['comment'] ?? '',
                'license_id' => $identifier['license_id'] ?? null,
                'file_id' => $identifier['file_id'] ?? 0,
            ];

            $key = $this->identifierPatchMergeKey($normalizedIdentifier);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $mergedRelIdentifiers[] = $normalizedIdentifier;
        }

        return $mergedRelIdentifiers;
    }

    private function identifierPatchMergeKey(array $identifier): string
    {
        return implode('|', [
            (string) ($identifier['identifier_type_id'] ?? ''),
            (string) ($identifier['value'] ?? ''),
            (string) ($identifier['comment'] ?? ''),
            (string) ($identifier['license_id'] ?? ''),
            (string) ($identifier['file_id'] ?? 0),
        ]);
    }

    public function createNewSearchRequest($request): Request
    {
        $searchData = ["field0" => [], "criterium0" => [], "search0" => []];

        foreach ($request->all() as $key => $value) {
            if ($key != "search") {
                $searchData[$key] = $value;
            } else {
                foreach ($value as $terms) {
                    $searchData['field0'][] = $terms['field'];
                    $searchData['criterium0'][] = $terms['criterium'];
                    $searchData['search0'][] = $terms['term'];
                }
            }
        }

        $newRequest = new Request();
        return $newRequest->merge($searchData);
    }

    public function fillRef($request, $ref, $update = false)
    {
        $nameColumns = $ref->list_names_columns('refs');
        $excludedColumns = ['keywords', 'old_parent_id', 'old_serial_id', 'parent_id'];

        foreach ($nameColumns as $name) {
            if (in_array($name, $excludedColumns, true)) {
                continue;
            }

            if ($name !== 'created_at' and $name !== 'updated_at' and $name !== 'user_id' and $name !== 'id') {
                if ($name === 'modifier_id') {
                    $ref[$name] = Auth::id();
                } elseif (array_key_exists($name, $request->input())) {
                    $ref[$name] = $request->input($name);
                } elseif ($update !== true) {
                    $ref[$name] = null;
                }
            } else {
                if (array_key_exists($name, $request->input())) {
                    $ref[$name] = $request->input($name);
                }
            }
        }

        if ($update !== true && !isset($request->primarytxt)) {
            $request->merge(['primarytxt' => 'false']);
            $ref['primarytxt'] = 'false';
        }

        if ($update !== true && !isset($request->literature)) {
            $request->merge(['literature' => 'false']);
            $ref['literature'] = 'false';
        }

        if (!isset($ref['type_id']) || !isset($ref['title']) || !isset($ref['year'])) {
            return false;
        }

        return $ref;
    }

    public function addNamesAndUpdateNameRef($request, $id)
    {
        $roles = Role::get();
        $nameFields = ['name', 'first_name', 'VIAF_id', 'WIKIDATA_id',
            'ISNI_id', 'GND_id', 'ORCID_id', 'gender', 'address', 'nationality',
            'birth_year', 'death_year', 'information'];

        foreach ($roles as $role) {
            if ((!empty($request->relNames[$role->name][0]))) {
                if (count($request->relNames[$role->name]) >= 1) {
                    $i = 0;
                    foreach ($request->relNames[$role->name] as $name) {
                        $newNameRef = new Name_ref;
                        $nameId = $name['id'] ?? null;
                        $surName = $name['name'] ?? '';
                        $firstName = $name['first_name'] ?? '';

                        if (!isset($nameId) && !isset($surName)) {
                            return "Error: Name can't be empty";
                        }

                        if (isset($nameId)) {
                            $newNameRef->name_id = $nameId;
                        } elseif (Name::where('name', $surName)->where('first_name', $firstName)->first() == null) {
                            $newName = new Name;
                            foreach ($nameFields as $field) {
                                if ($field == 'name') {
                                    $newName[$field] = $surName;
                                } elseif ($field == 'first_name') {
                                    $newName->first_name = $firstName;
                                } else {
                                    $newName[$field] = $name[$field] ?? null;
                                }
                            }
                            $newName->save();
                            $newNameRef->name_id = $newName->id;
                        } else {
                            $newNameRef->name_id = Name::where('name', $surName)->where('first_name', $firstName)->first()['id'];
                            $newName = Name::find($newNameRef->name_id);
                            foreach ($nameFields as $field) {
                                if ($field != 'name' and $field != 'first_name' && isset($name[$field])) {
                                    $newName[$field] = $name[$field];
                                }
                            }
                            $newName->save();
                        }

                        $newNameRef->role_id = $role->id;
                        $newNameRef->ref_id = $id;
                        $newNameRef->position = $i + 1;
                        $newNameRef->save();
                        $i++;
                    }
                }
            }
        }

        return true;
    }

    public function storeKeywords($request, $ref)
    {
        foreach ($request->relKeywords as $keyword) {
            if (isset($keyword['keyword_id'])) {
                continue;
            }
            if (!isset($keyword['keyword_id']) && !isset($keyword['name'])) {
                return false;
            }
        }

        $keywordIds = [];
        foreach ($request->relKeywords as $keyword) {
            if (isset($keyword['keyword_id'])) {
                $keywordIds[] = $keyword['keyword_id'];
            } else {
                $idStoredKeyword = KeywordController::searchInKeywordTranslation($keyword['name']);
                if (isset($idStoredKeyword)) {
                    $keywordIds[] = $idStoredKeyword->id;
                } else {
                    $keywordSearchNames = KeywordController::findKeywordInNames($keyword['name']);
                    $presentInDbNames = $keywordSearchNames->count() === 1 ? $keywordSearchNames[0] : null;
                    $newKeyword = new Keyword();
                    if ($presentInDbNames != null) {
                        $newKeyword->name = $presentInDbNames->name . ' ' . $presentInDbNames->first_name;
                        $newKeyword->name_id = $presentInDbNames->id;
                    } else {
                        $newKeyword->name = $keyword['name'];
                    }
                    [$keywordSave, $savedKeyword] = KeywordController::saveKeywordWithChecks($newKeyword);
                    if ($keywordSave != true) {
                        return false;
                    }
                    $keywordIds[] = $savedKeyword->id;
                }
            }
        }

        if (count($keywordIds) !== 0) {
            try {
                $ref->keywords()->sync($keywordIds);
            } catch (\Throwable $e) {
                return false;
            }
        } else {
            $ref->keywords()->detach();
        }
        return true;
    }

    public function storeIdentifiers($request, $id)
    {
        foreach ($request->relIdentifiers as $identifier) {
            if (!isset($identifier['value']) || !isset($identifier['identifier_type_id']) || !isset($identifier['license_id'])) {
                return 'Error saving identifier: missing fields.';
            }
        }

        IdentifierController::DeleteOldIdentifiers($id);

        foreach ($request->relIdentifiers as $identifier) {
            $newId = new Identifier;
            $newId['ref_id'] = $id;
            $newId['identifier_type_id'] = $identifier['identifier_type_id'];
            $newId['value'] = $identifier['value'];
            $newId['comment'] = $identifier['comment'] ?? '';
            $newId['license_id'] = $identifier['license_id'];
            $newId['file_id'] = $identifier['file_id'] ?? 0;
            $newId->timestamps = true;
            $newId->save();
        }
        return true;
    }
}
