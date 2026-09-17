<?php

namespace Yarm\Yarm\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureApiUserEnabled
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && !in_array($user->enabled, ['true', true, 1, '1'], true)) {
            $token = $user->currentAccessToken();

            if ($token && method_exists($token, 'delete')) {
                $token->delete();
            }

            return response()->json([
                'status' => 403,
                'message' => 'User account is disabled',
            ], 403);
        }

        return $next($request);
    }
}
