<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;

use Yarm\Yarm\Models\Identifier;
use Yarm\Yarm\Models\Identifier_type;
use Illuminate\Http\Request;

class IdentifierController extends Controller
{

    public function __construct()
    {
        //only use middleware('auth') if user can login (not on Website) -- ToDo check URL?
        $this->middleware('auth');
        $this->middleware('can:create-ref,edit-ref,update-ref')->only('store');
        $this->middleware('can:delete-ref')->only('DeleteOldIdentifiers');
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function store(Request $request, $destinationRefId = null)
    {
        //toDo validation, change!!
        /*
        //validate!
        $this->validate($request, [
         'title' => 'required'
         ]);*/

        if ($destinationRefId !== null)
            $ref_id = $destinationRefId;
        elseif ($request->id === null)
            $ref_id = $request->lastRefId;
        else
            $ref_id = $request->id;

        $values = $request->input('i_value');
        if ($values !== null) {
            //delete old identifiers
            IdentifierController::DeleteOldIdentifiers($ref_id);

            //save identifiers from request
            $i = 0;
            foreach ($values as $value) {
                $newId = new Identifier;
                $newId['ref_id'] = $ref_id;
                $newId['identifier_type_id'] = $request->input('i_type_id')[$i];

                $newId['value'] = $value;

                //toDo check formAdd.blade; set standard values!
                if ($request->input('i_comment')[$i] == null)
                    $comment = '';
                else
                    $comment = $request->input('i_comment')[$i];

                if ($request->input('i_file_id')[$i] == null)
                    $file_id = 0;
                else
                    $file_id = $request->input('i_file_id')[$i];

                $newId['comment'] = $comment;
                $newId['license_id'] = $request->input('i_license_id')[$i];
                $newId['file_id'] = $file_id;
                $newId->timestamps = true;
                try {
                    $success = $newId->save();
                    if ($success) {
                        //Todo return message, rollback if problems!!
                        //dd($newId->id);
                    }
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', $e->getMessage());
                }
                $i++;
            }
        }
    }

    /**
     * @param $id
     */
    static function DeleteOldIdentifiers($id)
    {
        $dataIds = Identifier::select()->where('ref_id', $id)->get();

        //delete old files
        if ($dataIds->isEmpty() != true) {
            foreach ($dataIds as $dataId) {

                $data = Identifier::find($dataId->id);
                if ($data !== null) {
                    try {
                        $success = $data->delete();
                    } catch (\Throwable $e) {
                        // return back()->with('alert-danger', $e->getMessage());
                    }
                }
            }
        }
    }


}
