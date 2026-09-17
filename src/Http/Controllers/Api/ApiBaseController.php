<?php

namespace Yarm\Yarm\Http\Controllers\Api;

use App\Http\Controllers\Controller;

class ApiBaseController extends Controller
{
    public static function sendResponse($result, $message, $code = 200)
    {
        if (isset($result))
            $response = [
                'status' => $code,
                'data' => $result,
                'message' => $message,
            ];
        else
            $response = [
                'status' => $code,
                'message' => $message,
            ];
        return response()->json($response, $code);
    }

    public static function sendError($error, $errorMessages = [], $code = 404)
    {
        $response = [
            'status' => $code,
            'message' => $error,
        ];

        if (!empty($errorMessages)) {
            $response['Error'] = $errorMessages;
        }

        return response()->json($response, $code);
    }
}
