<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\Auth;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Name_ref;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Models\Type;

class RefWritePreparationService
{
    public function addNamesAndUpdateNameRef($request, $id): void
    {
        $roles = Role::get();
        foreach ($roles as $role) {
            if (isset($request->input([$role['name'] . '_surname'])[0])) {
                if (count($request->input([$role['name'] . '_surname'])) >= 1) {
                    $i = 0;

                    foreach ($request->input([$role['name'] . '_surname']) as $surname) {
                        $newNameRef = new Name_ref;
                        $firstName = $request->input([$role['name'] . '_first_name'])[$i];
                        $selectedNameId = $request->input($role['name'] . '_id')[$i] ?? null;
                        $cutFromPos = 0;
                        $createNewName = false;

                        if ((strpos($firstName, '##') !== false) || (strpos($firstName, ' (create new)') !== false)) {
                            $createNewName = true;
                            $cutFromPos = strpos($firstName, '##') !== false
                                ? strpos($firstName, '##')
                                : strpos($firstName, ' (create new)');
                            $firstName = mb_substr($firstName, 0, $cutFromPos, "UTF-8");
                        }

                        $selectedName = null;
                        if (!empty($selectedNameId) && !$createNewName) {
                            $selectedName = Name::find($selectedNameId);
                        }

                        if ($selectedName !== null) {
                            $newNameRef->name_id = $selectedName->id;
                        } elseif ((Name::where('name', $surname)
                                    ->where('first_name', $firstName)
                                    ->first() == null) || $createNewName == true) {
                            $newName = new Name;
                            $newName->name = $surname;
                            $newName->first_name = $firstName;
                            $newName->save();
                            $newNameRef->name_id = $newName->id;
                        } else {
                            $newNameRef->name_id = Name::where('name', $surname)
                                ->where('first_name', $firstName)
                                ->first()['id'];
                        }

                        $newNameRef->role_id = $role['id'];
                        $newNameRef->ref_id = $id;
                        $newNameRef->position = $i + 1;
                        $newNameRef->save();
                        $i++;
                    }
                }
            }
        }
    }

    public function fillRef($request, $ref)
    {
        $nameColumns = $ref->list_names_columns('refs');
        foreach ($nameColumns as $name) {
            if ($name !== 'created_at' and $name !== 'updated_at' and $name !== 'user_id' and $name !== 'id') {
                if ($name === 'type_id') {
                    $ref[$name] = Type::where('name', $request->input($name))->first()['id'];
                } elseif ($name === 'genre_id' and $request->input($name) !== null) {
                    $ref[$name] = $request->input($name);
                } elseif ($name === 'modifier_id') {
                    $ref[$name] = Auth::id();
                } else {
                    try {
                        $ref[$name] = $request->input($name);
                    } catch (\Throwable $e) {
                    }
                }
            }
        }

        if (isset($request->primarytxt1) or isset($request->primarytxt2)) {
            $request->merge(['primarytxt' => 'true']);
            $ref['primarytxt'] = 'true';
        }
        if (isset($request->literature1) or isset($request->literature2)) {
            $request->merge(['literature' => 'true']);
            $ref['literature'] = 'true';
        }

        if (!isset($request->primarytxt)) {
            $ref['primarytxt'] = 'false';
        }
        if (!isset($request->literature)) {
            $ref['literature'] = 'false';
        }

        return $ref;
    }

    public function findOrCreateRef($request, $id): ?Ref
    {
        if (isset($request['submitButton_Copy'])) {
            $ref = new Ref;
            $ref['user_id'] = Auth::id();
            $ref['modifier_id'] = Auth::id();
            $ref->save();
        }

        if (isset($request['submitButton_Edit']) || isset($request['dups_edit'])) {
            $ref = Ref::find($id);
        }

        return $ref ?? null;
    }

    public function useGeoplaceForPlace($request): void
    {
        if (!empty($request['geo_place']) && empty($request['place'])) {
            $request['place'] = Place::where('id', '=', $request['geo_place'])->first()->name;
        }
    }
}
