<?php

namespace Yarm\Yarm\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class AuthController extends Controller
{

    /**
     * Login The User
     * @param Request $request
     * @return User
     */
    public function createToken(Request $request)
    {

        $user = $request->getUser();
        $password = $request->getPassword();

        if ((isset($user) && empty($user)) or (isset($password) && empty($password))) {
            return response()->json([
                'status' => 401,
                'message' => 'Email & Password does not match our records',
            ], 401);
        }

        $authenticated = Auth::attempt(['email' => $user, 'password' => $password, 'enabled' => 'true']);

        if (!$authenticated) {
            return response()->json([
                'status' => 401,
                'message' => 'Authentification failed',
            ], 401);

        } else {

            try {

                $user = User::where('email', $user)->first();

                //delete old tokens
                $user->tokens()->delete();

                //create expiration date
                $date = now()->addRealHours(2);

                return response()->json([
                    'status' => 200,
                    'message' => 'Token created successfully',
                    'token' => $user->createToken("API TOKEN", ['*'], $date)->plainTextToken,
                    'expiration date' => $date->format('Y-m-d H:i:s')
                ], 200);

            } catch (\Throwable $th) {
                report($th);

                return response()->json([
                    'status' => 500,
                    'message' => 'Unable to create API token.'
                ], 500);
            }
        }
    }

    public static function keepAlive($response = true)
    {
        try {
            $accessToken = auth()->user()->currentAccessToken();
            $accessToken->expires_at = $accessToken->last_used_at->addRealHours(2)->format('Y-m-d H:i:s');
            $status = $accessToken->save();
            $accessToken->touch();

            if ($response == true) {
                if ($status == true) {
                    return response()->json([
                        'status' => 200,
                        'message' => 'New expiration date token: ' . $accessToken->expires_at
                    ], 200);
                } else {
                    return response()->json([
                        'status' => 500,
                        'message' => 'Error: Update expiration date token not possible'
                    ], 500);
                }
            } else {
                if ($status == true) {
                    return true;
                } else {
                    return false;
                }
            }
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Error: Update expiration date token not possible'
            ], 500);
        }
    }


}
