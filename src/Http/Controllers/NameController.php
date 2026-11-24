<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;

use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Group;
use Illuminate\Http\Request;
use Yarm\Yarm\Services\ExtensionRegistry;

class NameController extends Controller
{
    /**
     * NameController constructor.
     */
    public function __construct()
    {
        $this->middleware(\Yarm\Yarm\Middleware\EnsureOptionalWebLogin::class)->only('getName');
//        $this->middleware('can:create-ref')->only('create', 'store');
//        $this->middleware('can:edit-ref')->only('edit');
//        $this->middleware('can:update-ref')->only('update');
//        $this->middleware('can:delete-ref')->only('destroy');
    }

    public function getName(Request $request)
    {
        $name = Name::findOrFail($request->id);
        if (!auth()->user() || auth()->user()->isWebsite()) {
            return response()->json($name->only(['id', 'name', 'first_name', 'VIAF_id', 'WIKIDATA_id']));
        }
        if ($request->boolean('manual_information')) {
            $service = app(\Yarm\Yarm\Services\PersonInformation::class);
            $parts = $service->split($name->information);
            $name->person_information_html = $service->html($name->information, false);
            $name->information_editable = $parts['editable'];
            $name->information = $parts['editable'] ? $parts['manual'] : '';
            foreach ($service->editorFields($name->getOriginal('information')) as $key => $value) $name->$key = $value;
        }
        return $name;
    }

    public static function addRefNamesData($q, $checked)
    {
        $user = auth()->user();
        abort_if($user === null, 403);

        $paginationValue = PaginationController::getPaginationItemCount();
        $colNames = ['id','name','first_name','VIAF_id','WIKIDATA_id','checked'];

        $query = Name::select('name', 'first_name', 'names.id as id', 'VIAF_id', 'WIKIDATA_id', 'checked');

        $adminnamesRestricted = (bool) app(ExtensionRegistry::class)
            ->option('name-administration', 'restricted', false);

        if ($adminnamesRestricted && !$user->isAdmin()) {
            $groupIds = Group::listGroups4user(true);
            $groupIds = is_array($groupIds) ? array_values($groupIds) : $groupIds->toArray();

            $query->leftJoin('name_ref', 'names.id', '=', 'name_ref.name_id')
                ->leftJoin('group_ref', 'group_ref.ref_id', '=', 'name_ref.ref_id');

            if (!empty($groupIds)) {
                $query->whereIn('group_ref.group_id', $groupIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($checked) {
            $query->where('names.checked','=','false');
        }

        $query->groupBy('id')
            ->orderBy('name')
            ->orderBy('first_name');

        if ($q != '') {
            $query->where('name', 'like', '%' . $q . '%');
        }

        $data = [
            'names' => $query->paginate($paginationValue),
            'colNames' => $colNames
        ];

        return $data;
    }

}
