<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Yarm\Yarm\Services\NameAuthorityEnrichmentService;

class ViafController extends Controller

{


    public static function getViafDataWithId(Request $request)
    {
        $id = $request->input('Id');

        return response()->json(
            app(NameAuthorityEnrichmentService::class)->getViafCluster((string) $id)
        );
    }

    public static function getViafData(Request $request)
    {
        $Name = $request->get('Name');

        return response()->json(
            app(NameAuthorityEnrichmentService::class)->getViafAutosuggest((string) $Name)
        );
    }


}
