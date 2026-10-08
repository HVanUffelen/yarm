<?php

namespace Yarm\Yarm\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureApiExportAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('sanctum')->user();
        if (($request->bearerToken() && !$user) || (!$user && config('yarm.login_obligatory'))) {
            return response()->json(['status' => 401, 'message' => 'Unauthenticated.'], 401);
        }
        if ($user) {
            Auth::shouldUse('sanctum');
            $request->setUserResolver(fn () => $user);
            if (!in_array($user->enabled, ['true', true, 1, '1'], true)
                || $user->hasRole('Guest') || !$user->can('export-ref')) {
                return response()->json(['status' => 403, 'message' => 'Export not permitted.'], 403);
            }
        }
        return $next($request);
    }
}
