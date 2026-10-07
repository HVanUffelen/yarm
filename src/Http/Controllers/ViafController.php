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

        try {
            return response()->json(app(NameAuthorityEnrichmentService::class)->getViafCluster((string) $id));
        } catch (\InvalidArgumentException) {
            return response()->json(['error' => 'Invalid VIAF identifier.'], 422);
        } catch (\Throwable) {
            return response()->json(['error' => 'VIAF lookup failed. Please try again later.'], 502);
        }
    }

    public static function getViafData(Request $request)
    {
        $Name = $request->get('Name');

        try {
            return response()->json(app(NameAuthorityEnrichmentService::class)->getViafAutosuggest((string) $Name));
        } catch (\Throwable) {
            return response()->json(['error' => 'VIAF lookup failed. Please try again later.'], 502);
        }
    }


}
