<?php

use Illuminate\Support\Facades\Route;
use Yarm\Yarm\Middleware\EnsureApiUserEnabled;

Route::prefix('api')->group(function () {

    Route::group(['namespace' => 'Yarm\Yarm\Http\Controllers', 'middleware' => ['web']], function () {

        Route::get('/buildCustomExport', 'ExportController@buildCustomExport')
            ->middleware([\Yarm\Yarm\Middleware\EnsureApiExportAccess::class, 'throttle:yarm-api'])
            ->name('apiBuildCustomExport');
        Route::get('/citationFetch_data', 'RefListViewController@citationFetch_data')
            ->middleware([\Yarm\Yarm\Middleware\EnsureApiExportAccess::class, 'throttle:yarm-api'])
            ->name('apiCitationFetch');

    });

    Route::group(['middleware' => ['api', 'throttle:yarm-api']], function () {

        // public routes
        Route::post('/createToken', 'Yarm\Yarm\Http\Controllers\Api\AuthController@createToken');
        Route::get('/showMods/{fileId}', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@showMods')
            ->middleware(\Yarm\Yarm\Middleware\EnsureApiExportAccess::class);

        // protected routes
        Route::group(['middleware' => ['auth:sanctum', EnsureApiUserEnabled::class]], function () {
            Route::post('/refs', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@store');
            Route::post('/refs/batch-patch', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@batchPatch');
            Route::post('/refs/batch-update', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@batchUpdate');
            Route::patch('/refs/{id}', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@patch');
            Route::put('/refs/{id}', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@update');
            Route::get('/refs/{id}', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@show');
            Route::delete('/refs/{id}', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@destroy');
            Route::get('/showTableStructure/{table}', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@showTableStructure');
            Route::get('/listContentTable/{table}', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@listContentTable');
            Route::get('/keepAlive', 'Yarm\Yarm\Http\Controllers\Api\AuthController@keepAlive');
            Route::get('/search', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@search');
            Route::post('/fileUpload', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@fileUpload');
            Route::post('/fileDelete', 'Yarm\Yarm\Http\Controllers\Api\ApiRefController@fileDelete');
        });
    });
});
