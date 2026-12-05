<?php
namespace Yarm\Yarm\Http\Controllers\Admin\Tables;

use App\Http\Controllers\Controller;

use Yarm\Yarm\Http\Controllers\PaginationController;
use Yarm\Yarm\Http\Controllers\SearchController;
use Yarm\Yarm\Http\Controllers\ValidationController;
use Yarm\Yarm\Http\Controllers\DataCleaningController;
use Yarm\Yarm\Http\Controllers\NameController;
use Yarm\Yarm\Models\Format;
use Yarm\Yarm\Models\Group_ref;
use Yarm\Yarm\Models\Group_user;
use Yarm\Yarm\Models\Identifier;
use Yarm\Yarm\Models\Keyword;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Models\Type;
use Yarm\Yarm\Models\Style;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Option;
use Yarm\Yarm\Models\Name;
use Illuminate\Http\Request;
use DB;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Session;
use Redirect, Response;
use Illuminate\Support\Facades\Validator;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Support\DatabaseCompatibility;

class AdminTablesController extends Controller
{
    /**
     * AdminTablesController constructor.
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:modify-own-options')->only('edit', 'storeOptionsUserSidebar', 'createColumnOptionsFromRequest', 'store');
        $this->middleware('can:admin')->except('edit', 'store', 'adminFetch_data', 'storeOptionsUserSidebar', 'createColumnOptionsFromRequest');

    }

    /**
     * @param $modelName
     * @return array
     */
    private function chooseModel($modelName)
    {
        $extensionModel = app(ExtensionRegistry::class)->first('admin-table.model', lcfirst((string) $modelName));
        if (is_array($extensionModel)) {
            return [$extensionModel['model'], $extensionModel['view']];
        }

        if ($modelName == 'user')
            $model = 'App\Models\\' . ucfirst($modelName);
        else
            $model = 'Yarm\Yarm\Models\\' . ucfirst($modelName);

        if ($modelName == 'user')
            $view = 'yarm::ydbviews.user.userTable';
        else
            $view = 'yarm::ydbviews.admin_tables.admin.adminTables';

        return array($model, $view);
    }

    //Todo lang ->....


    /**
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function adminFetch_data(Request $request)
    {
        $paginationValue = PaginationController::getPaginationItemCount();
        $pagination = $paginationValue;
        if ($request->ajax()) {
            $request->validate([
                'type' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z][A-Za-z0-9_]*$/'],
                'query' => ['nullable', 'string', 'max:4096'],
            ]);
            //look for item in search-window
            $q = (string) $request->get('query', '');
            $q = str_replace(" ", "%", $q);
            $modelName = strtolower($request->get('type'));

            //Return to data_cleaning if 'modelName' = 'checkdupsnames'
            //error_log($modelName);
            $extensionResponse = app(ExtensionRegistry::class)->first('admin-table.fetch', $modelName, $q);
            if ($extensionResponse !== null) {
                return $extensionResponse;
            } elseif ($modelName == 'filesnotfound') {
                return view('yarm::ydbviews.data_cleaning.files.inc.fileNotFound_data')->with(DataCleaningController::addFileNotFoundData($q));
            } elseif ($modelName == 'allrefnames') {
                return view('yarm::ydbviews.names.inc.tableDataNames')->with(NameController::addRefNamesData($q, false));
            } elseif ($modelName == 'alluncheckedrefnames') {
                return view('yarm::ydbviews.names.inc.tableDataNames')->with(NameController::addRefNamesData($q, true));
            } else {
                // General administration tables are not authenticated lookups.
                // Authorize before selecting a model or querying any table.
                Gate::authorize('admin');
                list($model, $view) = $this->chooseModel($modelName);
                $instanceModel = new $model;
                $data = array();

                if ($modelName == 'user') {
                    $data['TblData'] = $instanceModel->select()
                        ->where('name', 'like', '%' . $q . '%')
                        ->orWhere('email', 'like', '%' . $q . '%')
                        ->orderBy('name', 'asc')->paginate($paginationValue);
                } else if ($modelName == 'option') {
                    $data['TblData'] = $instanceModel->select()
                        ->where('user_id', 'like', '%' . $q . '%')
                        ->orderBy('user_id', 'asc')->paginate($paginationValue);
                } else if ($modelName == 'roles4user') {
                    $data['TblData'] = $instanceModel->select()
                        ->where('role', 'like', '%' . $q . '%')
                        ->orderBy('role', 'asc')->paginate($paginationValue);
                } else {
                    $data['TblData'] = app(ExtensionRegistry::class)
                        ->first('admin-table.search-query', $modelName, $instanceModel, $q, $paginationValue)
                        ?? $instanceModel->select()
                            ->where('name', 'like', '%' . $q . '%')
                            ->orderBy('name', 'asc')->paginate($paginationValue);
                }

                //append data from request (model=....)
                $data['TblName'] = $modelName . 's';
                $data['TblColNames'] = DatabaseCompatibility::columns(strtolower($data['TblName']));
                $data['TblModel'] = $modelName;
                //Language selectbox in Modal
                $data['Languages'] = Language::pluck('name', 'id');
                $data['Groups'] = Group::pluck('name', 'id');
                $data['Formats'] = Format::where('enabled', '=', 'true')->orderBy('name')->pluck('name', 'id');
                $data['Styles'] = Style::where('enabled', '=', 'true')->orderBy('name')->pluck('name', 'id');
                $data['Roles4users'] = Roles4user::pluck('role', 'id');

                $data = app(ExtensionRegistry::class)->apply('admin-table.data', $data, $modelName, false);
                if ($modelName == 'user')
                    return view('yarm::ydbviews.user.inc.userTable_data', $data);
                else
                    return view('yarm::ydbviews.admin_tables.inc.adminTables_data', $data);
            }
        }
    }

    /**
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function index(Request $request)
    {
        //Check if model = user
        $paginationValue = PaginationController::getPaginationItemCount();

        list($model, $view) = $this->chooseModel($request->Model);

        $instanceModel = new $model;
        $data = array();

        //Check which model is selected
        if ($request->Model == 'roles4user') {
            $data['TblData'] = $instanceModel->select()->orderBy('role', 'asc')
                ->paginate($paginationValue);
        } else if ($request->Model == 'option') {
            $data['TblData'] = $instanceModel->select()->orderBy('id', 'asc')
                ->paginate($paginationValue);
        } else {
            $data['TblData'] = app(ExtensionRegistry::class)
                ->first('admin-table.index-query', lcfirst((string) $request->Model), $instanceModel, $paginationValue)
                ?? $instanceModel->select()->orderBy('name', 'asc')->paginate($paginationValue);
        }

        //Append data from request (model=....)
        $data['TblData']->appends(request()->input())->links();
        $data['TblName'] = $request->Model . 's';
        $data['TblColNames'] = DatabaseCompatibility::columns(strtolower($data['TblName']));
        $data['TblModel'] = $request->Model;

        $data = app(ExtensionRegistry::class)
            ->apply('admin-table.data', $data, lcfirst((string) $request->Model), false);

        //Language selectBox in Modal
        $data['Languages'] = Language::pluck('name', 'id');
        //Todo use here config.yarm!!! for standard group!
        $data['Groups'] = Group::where('name', '!=', 'Standard')->pluck('name', 'id');
        $data['Export_Formats'] = Format::where('enabled', '=', 'true')->orderBy('name')->pluck('name', 'id');
        $data['View_Styles'] = Style::where('enabled', '=', 'true')->orderBy('name')->pluck('name', 'id');
        $data['Roles4users'] = Roles4user::pluck('role', 'id');

        if ($request->Model == 'name') {
            $data['xLinks'] = [];
        }
        return view($view, $data);
    }

    /**
     * @param $request
     */
    private function storeOptionsUserSidebar($request)
    {
        //Check valid request to prevent XSS!
        list($isValid, $error_messages) = ValidationController::validateRequest($request);

        //Return back with error message
        if ($isValid == false) {
            return back()->with('alert-danger', 'Error: validation (' . $error_messages . ')');
        }

        //Validate special input fields
        $validator = Validator::make($request->all(), [
            'records_per_page' => 'required|numeric|lte:100',
            'max_elastic' => 'required|numeric|lte:1000'
        ]);

        //Return errors when fails
        if ($validator->fails()) {
            $error_message = $validator->errors()->first();
            return back()->with('alert-danger', 'Error: validation (' . $error_message . ')');
        } else {
            $options = new Option;
            $optionsCols = [];

            $optionsCols = $this->createColumnOptionsFromRequest($request, $optionsCols);
            $options->updateOrCreate(['user_id' => $request->user()->id], $optionsCols);

            //forget Session values (middleware will reset userLanguage, userLanguage_user_id and app()->locale
            Session::forget(['userLanguage', 'userLanguage_user_id']);

            if (isset($request['user_groups-select'])) {
                $this->updatePreselectedGroup($request->user()->id, $request['user_groups-select']);

            }
        }
    }

    public function updatePreselectedGroup($userId, $selectedGroup)
    {

        Group_user::where('user_id', '=', $userId)->update(array('preselected' => 'false'));

        if ($selectedGroup[0] != 1) {
            $newGroupId = Group_user::where('group_id', '=', $selectedGroup)
                ->where('user_id', '=', $userId)
                ->pluck('id')
                ->first();
            $user_group = Group_user::find($newGroupId);
            $user_group->preselected = 'true';
            $user_group->save();
        }
    }

    public function createColumnOptionsFromRequest($request, $optionsCols)
    {

        //Checkbox enable auto completion
        if (isset($request['show_auto_completion_modal']) && ($request['show_auto_completion_modal'] === 'true' || $request['show_auto_completion_modal'] === '1')) {
            $show_auto_completion = 'true';
        } else {
            $show_auto_completion = 'false';
        }

        //Checkbox enable bookshelf
        if (isset($request['show_bookshelf_modal']) && ($request['show_bookshelf_modal'] === 'true' || $request['show_bookshelf_modal'] === '1')) {
            $show_bookshelf = 'true';
        } else {
            $show_bookshelf = 'false';
        }
        //selectlist enable show dups
        if (isset($request['show_dups_modal']) && (in_array($request['show_dups_modal'], [0, 1, 2]))) {
            $show_dups = $request['show_dups_modal'];
        } else {
            $show_dups = '0';
        }

        //Checkbox enable Check PDFs
        if (isset($request['check_files_modal']) && ($request['check_files_modal'] === 'true' || $request['check_files_modal'] === '1')) {
            $check_files = 'true';
        } else {
            $check_files = 'false';
        }

        //Checkbox Show Modal Names
        if (isset($request['show_modal_names_modal']) && ($request['show_modal_names_modal'] === 'true' || $request['show_modal_names_modal'] === '1')) {
            $show_modal_names = 'true';
        } else {
            $show_modal_names = 'false';
        }

        $optionsCols['show_auto_completion'] = $show_auto_completion;
        $optionsCols['show_bookshelf'] = $show_bookshelf;
        $optionsCols['show_dups'] = $show_dups;
        $optionsCols['check_files'] = $check_files;
        $optionsCols['show_modal_names'] = $show_modal_names;
        $optionsCols['export_style'] = $request['export_style-select'];
        $optionsCols['view_style'] = $request['view_style-select'];
        $optionsCols['language'] = $request['language-select'];
        if (isset($request['language_target-select']))
            $optionsCols['language_target'] = $request['language_target-select'];

        $optionsCols['records_per_page'] = $request['records_per_page'];
        if ($request['sortorder'])
            $optionsCols['sortorder'] = $request['sortorder'];
        $optionsCols['max_elastic'] = $request['max_elastic'];


        return $optionsCols;
    }

    /**
     * @param $request
     */
    private
    function storeOptionsUser($request)
    {
        //Check valid request to prevent XSS!
        list($isValid, $error_messages) = ValidationController::validateRequest($request);

        //Return back with error message
        if ($isValid == false) {
            return back()->with('alert-danger', 'Error: validation (' . $error_messages . ')');
        }

        //Validate input fields
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|numeric',
            'records_per_page' => 'required|numeric|lte:100',
            'language-select' => 'required|numeric',
            'language_target-select' => 'required|numeric'
        ]);

        //Return errors when fails
        if ($validator->fails()) {
            $error_message = $validator->errors()->first();
            return back()->with('alert-danger', 'Error: validation (' . $error_message . ')');
        } else {
            $options = new Option;
            $optionsCols = [];

            //Create options columns
            $optionsCols = $this->createColumnOptionsFromRequest($request, $optionsCols);

            return $options->updateOrCreate(['user_id' => $request['user_id']], $optionsCols);
        }
    }

    private function makeArrayLinks($request, $colName, $cols, $arrayLinks, $start)
    {
        foreach ($request[$colName->Field . '-select'] as $link) {
            if (!is_numeric($link)) {
                if ($start == false) {
                    $cols[$colName->Field] = $link;
                    $start = true;
                } else {
                    $cols[$colName->Field] .= ';' . $link;
                }
            } else {
                array_push($arrayLinks, $link);
            }
        }
        return array($arrayLinks, $cols[$colName->Field], $start);
    }

    private function makeXlinks($request, $cols, $colName, $dataId)
    {
        $cols[$colName->Field] = null;
        $start = false;
        $arrayLinks = [];
        if ($dataId == null) {
            if (isset($request[$colName->Field . '-select'])) {
                list($arrayLinks, $cols[$colName->Field], $start) = self::makeArrayLinks($request, $colName, $cols, $arrayLinks, $start);
            }
        } else {
            $xLinks = explode(';', (Name::find($dataId)->xLink));
            if (isset($request[$colName->Field . '-select'])) {
                list($arrayLinks, $cols[$colName->Field], $start) = self::makeArrayLinks($request, $colName, $cols, $arrayLinks, $start);
                foreach ($xLinks as $key => $xLink) {
                    if (in_array($key, $arrayLinks)) {
                        if ($start == false) {
                            $cols[$colName->Field] = $xLink;
                            $start = true;
                        } else {
                            $cols[$colName->Field] .= ';' . $xLink;
                        }
                    }
                }
            }
        }
        return $cols[$colName->Field];
    }


    public function addGeoPlace($request)
    {
        $present = Place::where('name', '=', $request->name)
            ->where('country', '=', $request->country)
            ->first();
        if ($present === null) {
            $place = new Place;
            $place->name = $request->name;
            $place->country = $request->country;
            $place->longitude = $request->longitude;
            $place->latitude = $request->latitude;
            $place->save();
            return $place;
        } else {
            return false;
        }
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        //Check valid request to prevent XSS!
        $validationRequest=clone $request;
        if (auth()->user()?->isAdmin() && strtolower((string)$request->tblDataSet_ModelName)==='name'
            && is_string($request->input('alternative_names'))) {
            // Catalogue qualifiers such as <1679-1754> are plain text, not tags.
            $variants=$request->input('alternative_names');
            $qualifiers=preg_replace('/<\s*[?\d][\d\s?.,–—\-\/]*>/', '', $variants);
            if ($qualifiers!==null && !str_contains($qualifiers,'<')) $validationRequest->request->remove('alternative_names');
        }
        // Imported authority variants may contain literal angle-bracket qualifiers.
        // Do not reject an unrelated identifier correction for unchanged stored text.
        if (auth()->user()?->isAdmin() && strtolower((string)$request->tblDataSet_ModelName)==='name'
            && $request->filled('tblDataSet_id') && $request->exists('alternative_names')) {
            $stored=Name::find($request->tblDataSet_id);
            // Single-line HTML inputs strip line breaks from imported variants.
            $inputValue=static fn($value)=>trim(str_replace(["\r","\n"],'',(string)$value));
            if ($stored && $inputValue($stored->alternative_names)===$inputValue($request->alternative_names)) {
                $validationRequest->request->remove('alternative_names');
                $request->merge(['alternative_names'=>$stored->alternative_names]);
            }
        }
        list($isValid, $error_messages) = ValidationController::validateRequest($validationRequest);

        //Return back with error message
        if ($request->ajax() && !$isValid) {
            return response()->json([
                'errors' => ['Error: validation (' . $error_messages . ')']
            ], 400);
        } else {
            if ($isValid == false) {
                return back()->with('alert-danger', 'Error: validation (' . $error_messages . ')');
            }
        }
        $dataId = $request->tblDataSet_id;
        $modelName = lcfirst($request->tblDataSet_ModelName);
        $tableName = strtolower($modelName . 's');


        if (isset($request->tblDataSet_ModelName) && strtolower($request->tblDataSet_ModelName) === 'place') {

            $validator = Validator::make($request->all(), [
                'name' => 'required|regex:/^([^0-9]*)$/',
                'country' => 'required|regex:/^([^0-9]*)$/',
                'longitude' => 'required|numeric',
                'latitude' => 'required|numeric'
            ]);

            if ($validator->fails()) {
                $error_message = $validator->errors()->first();
                //when json request XHR dann
                // return json
                $msg = 'Error: validation (' . $error_message . ')';
                if ($request->ajax()) {
                    return response()->json([
                        'errors' => [$msg]
                    ], 400);

                } else {
                    return back()->with('alert-danger', $msg);
                }

            } else {
                $request['name'] = ucfirst($request->name);
                $request['country'] = ucfirst($request->country);
            }
        }

        //If User is no admin and wan't to update or create place...
        if (isset($request->tblDataSet_ModelName)
            && strtolower($request->tblDataSet_ModelName) === 'place'
            && Auth()->user()->cannot('admin')
            && $dataId === null) {

            $addGeoPlaceResult = $this->addGeoPlace($request);

            if ($addGeoPlaceResult === false) {
                $msg = 'Place - ' . $request->name . ' already in DB - please choose from List!';
                if ($request->ajax()) {
                    return response()->json([
                        'errors' => [$msg]
                    ], 400);

                } else {
                    return back()->with('alert-danger', $msg);
                }
            } else {
                return response()->json($addGeoPlaceResult);
            }

            //if user wan't to update his options!
        } elseif (ucfirst($tableName) == 'Options') {
            if ($request['user_id']) {

                //if user wants to modify other user and user is not admin
                if ($request['user_id'] != Auth()->user()->id && Auth()->user()->cannot('admin'))
                    $request['user_id'] = Auth()->user()->id;

                $data = $this->storeOptionsUser($request);
                return Response::json($data);
            } else {
                $this->storeOptionsUserSidebar($request);
            }

            //user = admin
        } else {
            //Todo change this behavior, don't return forbidden, but close window if user is not admin
            abort_if(auth()->user()->cannot('admin'), '403');

            //check if model = user
            if ($modelName == 'user') {
                $userRole = $request['role'][0] ?? null;
                $userGroups = $request['group'] ?? null;
                $userLanguages = $request['language'] ?? null;
            }


            list($model, $view) = $this->chooseModel($modelName);

            $instanceModel = new $model;
            $tblColNames = DatabaseCompatibility::columns($tableName);
            $exeptions = ['created_at', 'updated_at', 'id', 'password', 'remember_token', 'email_verified_at'];
            $cols = [];

            foreach ($tblColNames as $colName) {
                if (!in_array($colName->Field, $exeptions)) {
                    if (isset($request[$colName->Field]))
                        $cols[$colName->Field] = $request[$colName->Field];
                    if ($colName->Field == 'enabled' && !isset($request[$colName->Field]))
                        $cols[$colName->Field] = 'false';
                    elseif ($colName->Field == 'enabled' && isset($request[$colName->Field]))
                        $cols[$colName->Field] = 'true';
                    if ($colName->Field == 'xLink')
                        $cols[$colName->Field] = $this->makeXlinks($request, $cols, $colName, $dataId);
                }
            }
            try {
                if ($modelName == 'user') {
                    $data = $instanceModel->findOrNew($dataId);
                    foreach ($cols as $field => $value) {
                        $data->{$field} = $value;
                    }
                    $data->save();
                } elseif ($modelName === 'name') {
                    if ($request->exists('information')) $cols['information'] = $request->input('information');
                    $data = \Illuminate\Support\Facades\DB::transaction(function () use ($dataId, $cols, $request) {
                        $person = $dataId ? Name::whereKey($dataId)->lockForUpdate()->firstOrFail() : new Name;
                        $cols['information'] = app(\Yarm\Yarm\Services\PersonInformation::class)->saveEditor($person->information, $request);
                        $person->fill($cols)->save();
                        return $person;
                    });
                } else {
                    $data = $instanceModel->updateOrCreate(['id' => $dataId], $cols);
                }

                $data = app(ExtensionRegistry::class)
                    ->apply('admin-table.data', $data, lcfirst((string) $modelName), true);
                if ($modelName == 'user') {
                    $user = $data;
                    if ($userRole !== null) {
                        $user->roles()->sync($userRole);
                    }
                    if ($userGroups !== null) {
                        $user->groupsPivot()->sync($userGroups);
                    }
                    $options = new Option;
                    $optionsCols = [];
                    $optionsUser = $options->where('user_id', $user->id)->first();

                    if (isset($optionsUser) && $userLanguages !== null) {
                        //$optionsCols['user_groups'] = $userGroups;
                        $optionsCols['language_target'] = $userLanguages;
                    } elseif ($userLanguages !== null) {
                        $optionsCols['records_per_page'] = 5;
                        $optionsCols['show_auto_completion'] = true;
                        $optionsCols['language'] = 10;
                        //$optionsCols['user_groups'] = $userGroups;
                        $optionsCols['language_target'] = $userLanguages;
                    }

                    if (!empty($optionsCols)) {
                        $options->updateOrCreate(['user_id' => $user->id], $optionsCols);
                    }
                    return Response::json($data);
                } else {
                    return Response::json($data);
                }
            } catch (\Illuminate\Validation\ValidationException $e) {
                throw $e;
            } catch (\Throwable $e) {
                return Response::json(['alert-danger', $e->getMessage()]);
            }
        }
    }


    /**
     * @param $modelAndid
     * @return mixed Response::json($data)
     */
    public
    function edit($modelAndid)
    {
        $validated = Validator::make(['selector' => $modelAndid], [
            'selector' => ['required', 'string', 'max:110', 'regex:/^[A-Za-z][A-Za-z0-9_]*&[1-9][0-9]*$/'],
        ])->validate();
        $arrayModelAndid = explode('&', $validated['selector']);

        if (Auth()->user()->cannot('admin')) {
            // The self-service settings route must not become a model selector.
            abort_unless(strtolower($arrayModelAndid[0]) === 'option', 403);
            $arrayModelAndid[0] = 'option';
            $arrayModelAndid[1] = Auth()->user()->id;
        }

        list($model, $view) = $this->chooseModel($arrayModelAndid[0]);
        $instanceModel = new $model;

        if ($model == 'Yarm\Yarm\Models\Option') {
            $data = Option::where('user_id', $arrayModelAndid[1])->firstOrFail();
            $data['language'] = $data?->language;
            $data['records_per_page'] = $data?->records_per_page;
            $data['show_auto_completion'] = $data?->show_auto_completion;
            $data['show_dups'] = $data?->show_dups;
            $data['max_elastic'] = $data?->max_elastic;
            $data['sortorder'] = $data?->sortorder;
            $data['view_style'] = $data?->view_style;
            $data['export_style'] = $data?->export_style;
            $data['user_groups'] = Group_user::groupId($arrayModelAndid[1]);
            return Response::json($data);
        } else {
            $data = $instanceModel->findOrFail($arrayModelAndid[1]);
        }
        if ($model == 'App\Models\User') {
            $modelOptions = new Option;
            $data['languages'] = $modelOptions->where('user_id', $arrayModelAndid[1])->pluck('language_target', 'id')->first();
            $data['roles'] = json_encode(array($instanceModel->find($arrayModelAndid[1])->roles()->first()['id']));
            $data['groups'] = json_encode(Group_user::groupIds4User($arrayModelAndid[1]));
        } else if ($model == 'Yarm\Yarm\Models\Name') {
            $information = app(\Yarm\Yarm\Services\PersonInformation::class);
            $parts = $information->split($data->information);
            foreach ($information->editorFields($data->information) as $key => $value) $data[$key] = $value;
            $data['person_information_html'] = $information->html($data->information, false);
            $data['information_editable'] = $parts['editable'];
            $data['information'] = $parts['editable'] ? $parts['manual'] : '';
            $arr = explode(';', (Name::find($arrayModelAndid[1])->xLink));
            $data['xLinks'] = $arr;
            $data['xLinksIds'] = array_keys($arr);
        } else {
            $data['languages'] = 0;
            $data['groups'] = 0;
            $data['roles'] = 0;
        }

        return Response::json($data);
    }

    private
    function checkIfremoveGroupsAllowed($model, $id)
    {
        $refs = Group_ref::where('group_id', '=', $id)->first();
        $user_groups = Group_user::where('group_id', '=', $id)
            ->Where('user_id', '!=', Auth()->user()->id)
            ->first();
        if (isset($refs) || isset($user_groups))
            return false;
        else
            return true;
    }

    private
    function checkIfremoveAllowedUsedForRefs($name, $id)
    {

        if ($name == 'statuse')
            $name = 'status';

        if ($name != 'language')
            $refs = Ref::where($name . '_id', '=', $id)->first();
        else
            $refs = Ref::where($name . '_source_id', '=', $id)
                ->orWhere($name . '_target_id', '=', $id)
                ->first();

        if (isset($refs))
            return false;
        else
            return true;
    }

    private
    function checkIfremoveAllowed($name, $id)
    {
        $returnValue = true;
        $items = null;

        if ($name == 'style') {
            $items = Option::where('view_style', '=', $id)
                ->orWhere(
                    'view_style',
                    '=',
                    app(\Yarm\Yarm\Services\ReferenceDataResolver::class)
                        ->styleId(config('yarm.default_view_style', 'YARM'))
                )
                ->first();
        } elseif ($name == 'format') {
            $items = Option::where('export_style', '=', $id)
                ->first();
        } elseif ($name == 'place') {
            $items = DB::table('place_ref')->where('place_id', '=', $id)
                ->first();
        } elseif ($name == 'identifier_type') {
            $items = Identifier::where('identifier_type_id', '=', $id)
                ->first();
        } elseif ($name == 'role') {
            $items = DB::table('name_ref')->where('role_id', '=', $id)
                ->first();
        }

        if (isset($items))
            $returnValue = false;

        return $returnValue;
    }


    /**
     * @param $modelAndId
     * @return mixed Response::json($data)
     */
    public
    function destroy($modelAndId)
    {
        $arrayModelAndId = explode('&id', $modelAndId);


        list($model, $view) = $this->chooseModel($arrayModelAndId[0]);
        $instanceModel = new $model;
        $allowed = true;

        //check if model = user
        if ($arrayModelAndId[0] === 'user') {
            if ($arrayModelAndId[1] != Auth()->user()->id) {
                $user = $instanceModel->find($arrayModelAndId[1]);
                $user->enabled = 'false';
                $data = $user->save();
                $user->tokens()->delete();
                return Response::json($user);
            } else {
                $error_messages[] = 'You can not delete yourself.';
                return Response::json(array(
                    'success' => false,
                    'errors' => $error_messages
                ), 400);
            }
        }

        //check other models
        if (strtolower($arrayModelAndId[0]) == 'group')//check if group is in use!
            $allowed = self::checkIfremoveGroupsAllowed($model, $arrayModelAndId[1]);
        elseif (in_array($arrayModelAndId[0], ['genre', 'language', 'statuse', 'type']))
            $allowed = self::checkIfremoveAllowedUsedForRefs($arrayModelAndId[0], $arrayModelAndId[1]);
        elseif (in_array($arrayModelAndId[0], ['place']))
            $allowed = self::checkIfremoveAllowed($arrayModelAndId[0], $arrayModelAndId[1]);
        elseif (in_array($arrayModelAndId[0], ['format', 'style']))
            $allowed = self::checkIfremoveAllowed($arrayModelAndId[0], $arrayModelAndId[1]);
        elseif (in_array($arrayModelAndId[0], ['identifier_type']))
            $allowed = self::checkIfremoveAllowed($arrayModelAndId[0], $arrayModelAndId[1]);
        elseif (in_array($arrayModelAndId[0], ['role']))
            $allowed = self::checkIfremoveAllowed($arrayModelAndId[0], $arrayModelAndId[1]);
        elseif (in_array($arrayModelAndId[0], ['name']))
            $allowed = self::checkIfremoveAllowed($arrayModelAndId[0], $arrayModelAndId[1]);

        if ($allowed == true) {
            if (in_array($arrayModelAndId[0], ['name'])) {
                $detachRefs = $instanceModel->find($arrayModelAndId[1])->refs()->detach();
                self::detachKeywords($instanceModel->find($arrayModelAndId[1])->id);
                $data = $instanceModel->destroy($arrayModelAndId[1]);
            } else {
                $data = $instanceModel->where('id', $arrayModelAndId[1])->delete();
            }
            return Response::json($data);
        } else {
            //To do Lang
            if ($arrayModelAndId[0] == 'statuse')
                $arrayModelAndId[0] = 'status';

            $error_messages[] = 'Delete not allowed. <span class="font-weight-bold">' . strtoupper($arrayModelAndId[0]) . '</span> in use!';

            return Response::json(array(
                'success' => false,
                'errors' => $error_messages
            ), 400);
        }
    }
    private function detachKeywords($id){
        $keywords = Keyword::where('name_id','=',$id)->get();
        foreach ($keywords as $keyword){
            $keyword->name_id = null;
            $keyword->save();
        }
    }
}
