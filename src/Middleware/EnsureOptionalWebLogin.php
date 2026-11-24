<?php

namespace Yarm\Yarm\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureOptionalWebLogin
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->is('api/*') && config('yarm.login_obligatory') && !$request->user()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->guest(route('login'));
        }
        return $next($request);
    }
}
