<?php
//route::get('/',function() {return view('yarm::welcome');});

use Illuminate\Support\Facades\Route;

Route::group(['namespace' => 'Yarm\Yarm\Http\Controllers', 'middleware' => ['web']], function () {

    route::get('login', 'Auth\LoginController@showLoginForm')->name('login');
    route::post('login', 'Auth\LoginController@login');
    route::post('logout', 'Auth\LoginController@logout')->name('logout');
    route::get('register', 'Auth\RegisterController@showRegistrationForm')->name('register');
    route::post('registerUser', 'Auth\RegisterController@register')->name('registerUser');
    route::get('password/reset', 'Auth\ForgotPasswordController@showLinkRequestForm')->name('password.request');
    route::post('password/email', 'Auth\ForgotPasswordController@sendResetLinkEmail')->name('password.email');
    route::get('password/reset/{token}', 'Auth\ResetPasswordController@showResetForm')->name('password.reset');
    route::post('password/reset', 'Auth\ResetPasswordController@reset')->name('password.update');
    route::get('password/confirm', 'Auth\ConfirmPasswordController@showConfirmForm')->name('password.confirm');
    route::post('password/confirm', 'Auth\ConfirmPasswordController@confirm');
    route::get('email/verify', 'Auth\VerificationController@show')->name('verification.notice');
    route::get('email/verify/{id}/{hash}', 'Auth\VerificationController@verify')->name('verification.verify');
    route::get('email/resend', 'Auth\VerificationController@resend')->name('verification.resend');


    Route::get('/', 'RefController@index')->name('home' . strtoupper(config('yarm.sys_name')));
    Route::get('/dashboard', 'DashboardController@index')->name('dashboard-auth');
    Route::get('/home', 'HomeController@index')->name('home');

    //Change password as Logged In User
    Route::match(['get', 'post'], '/changePassword', 'HomeController@showChangePasswordForm')->name('changePassword');
    Route::post('/doChangePassword', 'HomeController@changePassword')->name('doChangePassword');

    //Routes for autocomplete!!!
    Route::get('search', 'AutocompleteController@index');
    Route::get('autocomplete', 'AutocompleteController@search');
    Route::get('/refSearch', 'AutocompleteController@refSearch');
    Route::get('/containerSearch', 'AutocompleteController@containerSearch');
    Route::get('/placeSearch', 'AutocompleteController@placeSearch');
    Route::get('/keywordSearch', 'AutocompleteController@keywordSearch');
    Route::get('/nameSearchSlim', 'AutocompleteController@nameSearchSlim');

    //Routes for VIAF
    Route::get('/viafAutoSuggest', 'ViafController@getViafData')
        ->name('viafAutoSuggest');
    Route::get('/viafGetDataWithId', 'ViafController@getViafDataWithId')
        ->name('viafGetDataWithId');

    //Route for Stats on Website ONLY USE FOR DLBT ToDo (make DLBT package???)
    Route::get('/show' . strtoupper(config('yarm.sys_name')) . 'Stats', 'showStatsController@showStats');
});

Route::group(['namespace' => 'Yarm\Yarm\Http\Controllers', 'prefix' => strtolower(config('yarm.sys_name')), 'middleware' => ['web']], function () {

    //Routes administration tables
    Route::resource('/adminTables', 'Admin\Tables\AdminTablesController');
    Route::get('/adminFetch_data', 'Admin\Tables\AdminTablesController@adminFetch_data')
        ->name('adminFetch-ajax');

    //Keywords
    Route::post('/keywords/store_ajax', 'KeywordController@storeAjax')
        ->name('keywordStore-ajax');
    Route::get('/keywords/keywords_inc/{id}', 'KeywordController@getKeywordsInc')
        ->name('getKeywordInc');

    //Names
    Route::get('/getNamesData', 'RefController@getNamesData')
        ->name('getNames-ajax');
    Route::post('/createName', 'RefController@createNewName')
        ->name('create_name');
    Route::post('/updateName', 'RefController@updateName')
        ->name('update_name');
    Route::get('/getName', 'NameController@getName')
        ->name('get_name');

    //Citations
    Route::get('/citationFetch_data', 'RefListViewController@citationFetch_data')
        ->name('citationFetch-ajax');
    Route::get('/citationFetchSearch_data', 'RefListViewController@citationFetchSearch_data')
        ->name('citationFetchSearch-ajax');
    //files , secondaries, primaries, chapters...
    Route::get('/citationView/detail/{serial}/', 'RefListViewController@citationViewDetail')
        //->where('serial', '[0-9]+')
        ->name('citationViewDetail-ajax');
    Route::get('/citationView/secondary_literature/{ref_id}/', 'RefListViewController@listSecondaryLiterature')
        ->name('citationViewSecondaryLiterature-ajax');
    Route::get('/citationView/primary/{ref_id}/', 'RefListViewController@listPrimary')
        ->name('citationViewPrimary-ajax');
    Route::get('/citationView/translations/{ref_id}/', 'RefListViewController@listTranslations')
        ->name('citationViewTranslations-ajax');
    Route::get('/citationView/adaptations/{ref_id}/', 'RefListViewController@listAdaptations')
        ->name('citationViewAdaptations-ajax');
    Route::get('/citationView/anthologies/{ref_id}/', 'RefListViewController@listAnthologies')
        ->name('citationViewAnthologies-ajax');
    Route::get('/citationFetchSelected_data/{value}', ['uses' => 'RefListViewController@citationFetchSelected_data', 'as' => 'showPreSelectedFetchedData'])
        ->name('citationFetchSelected_data');

    //Download
    Route::get('/downloadFile', 'ExportController@downloadFile')
        ->name('downloadFile');
    Route::get('/downloadNotImported', 'ExportController@downloadNotImported')
        ->name('downloadNotImported');

    //Image-link
    Route::get('/image', 'FileController@imageLink')->name('image.imageLink');
    Route::get('/thumbnail', 'FileController@thumbnailLink')->name('image.thumbnailLink');

    //Export
    Route::get('/export', 'ExportController@export')
        ->name('export');
    Route::get('/review/auto-checked/show', 'BulkReviewController@showAutoChecked')
        ->name('reviewAutoCheckedShow');
    Route::post('/review/auto-checked/mark-checked', 'BulkReviewController@markSelectedAutoCheckedAsChecked')
        ->name('reviewAutoCheckedMarkChecked');
    Route::post('/review/delete-selected', 'BulkReviewController@deleteSelected')
        ->name('reviewDeleteSelected');
    Route::get('/exports/dbnl', 'DBNLController@showTranslations')
        ->name('exports.dbnl');
    Route::get('/exports/dbnl/bibliography', 'DBNLController@bibliography')
        ->name('exports.dbnl.bibliography');

    //Download as converted File
    Route::get('/downloadFileAs', 'ExportController@exportAs')
        ->name('exportAs');

    //Import
    Route::get('/import', 'ImportController@index')->name('import');
    Route::post('import-data', array('uses' => 'ImportController@import'));
    Route::get('/import-runs/{id}', 'ImportRunController@show')->name('importRunsShow');
    Route::get('/import-runs/{id}/skipped', 'ImportRunController@downloadSkipped')->name('importRunsDownloadSkipped');
    Route::get('/import/runs/{id}', fn ($id) => redirect()->route('importRunsShow', ['id' => $id]));
    Route::get('/import/runs/{id}/skipped', fn ($id) => redirect()->route('importRunsDownloadSkipped', ['id' => $id]));
    Route::get('/refs/create', 'RefController@create')
        ->name('create');
    Route::resource('/refs', 'RefController')->only([
        'show', 'store', 'update', 'edit', 'destroy']);

    //Dup checker
    Route::get('/editDup/{ids}', 'DupController@edit')
        ->name('editDup');
    Route::put('/updateDup/{id}', 'DupController@update')
        ->name('updateDup');

    //Search
    Route::get('/search', 'SearchController@search')
        ->name('search');
    Route::get('/searchForm', 'SearchController@searchForm')
        ->name('searchForm');
    //->middleware('verified');
    Route::get('/searchFormRefine', 'SearchController@searchFormRefine')
        ->name('searchRefine');
    Route::get('/showSelected/{value}', ['uses' => 'RefListViewController@showPreSelectedData', 'as' => 'showPreSelectedData'])
        ->name('showSelected');
    Route::get('/searchParent, RefListViewController@showParents')
        ->name('showParents');

    //Routes for API
    //toDo delete as soon as API is active!!
    Route::get('/export/buildCustomExport', 'ExportController@buildCustomExport')
        ->name('buildCustomExport');

    Route::get('CDZP', 'RefController@CDZP');

});
