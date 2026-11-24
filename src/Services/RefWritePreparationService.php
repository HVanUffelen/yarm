<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Name_ref;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Models\Statuse;
use Yarm\Yarm\Models\Type;

class RefWritePreparationService
{
    public function normalizeCreateStatus($request): void
    {
        $status = $request->input('status_id');
        if ((is_int($status) || (is_string($status) && ctype_digit($status)))
            && (int) $status > 0 && Statuse::whereKey($status)->exists()) {
            return;
        }

        $checked = Statuse::where('name', 'Checked')->value('id');
        if ($checked === null) {
            throw ValidationException::withMessages([
                'status_id' => __('The default Checked status is missing. Please contact an administrator.'),
            ]);
        }

        $request->merge(['status_id' => $checked]);
    }

    public function addNamesAndUpdateNameRef($request, $id): void
    {
        $roles = Role::get();
        foreach ($roles as $role) {
            $surnames = (array) $request->input($role['name'] . '_surname', []);
            $firstNames = (array) $request->input($role['name'] . '_first_name', []);
            $selectedNameIds = (array) $request->input($role['name'] . '_id', []);
            $rowCount = max(count($surnames), count($firstNames), count($selectedNameIds));
            $position = 1;

            for ($i = 0; $i < $rowCount; $i++) {
                $surname = (string) ($surnames[$i] ?? '');
                $firstName = (string) ($firstNames[$i] ?? '');
                $selectedNameId = $selectedNameIds[$i] ?? null;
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
                    $nameId = $selectedName->id;
                } elseif (trim($surname) === '' && trim($firstName) === '') {
                    continue;
                } elseif ((Name::where('name', $surname)
                        ->where('first_name', $firstName)
                        ->first() == null) || $createNewName == true) {
                    $newName = new Name;
                    $newName->name = $surname;
                    $newName->first_name = $firstName;
                    $newName->save();
                    $nameId = $newName->id;
                } else {
                    $nameId = Name::where('name', $surname)
                        ->where('first_name', $firstName)
                        ->first()['id'];
                }

                $newNameRef = new Name_ref;
                $newNameRef->name_id = $nameId;
                $newNameRef->role_id = $role['id'];
                $newNameRef->ref_id = $id;
                $newNameRef->position = $position;
                $newNameRef->save();
                $position++;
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
                } elseif ($name === 'notes' && $request->boolean('notes_manual_only')) {
                    $existing=(string)$ref->getRawOriginal('notes');
                    $ref[$name]=$request->exists('notes')
                        ? app(ImportNoteService::class)->replaceManual($existing,(string)$request->input('notes'))
                        : $existing;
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
