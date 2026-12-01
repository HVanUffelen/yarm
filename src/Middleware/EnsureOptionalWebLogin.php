<?php

namespace Yarm\Yarm\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureOptionalWebLogin
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->is('api/*') && config('yarm.login_obligatory') && !$request->user()) {
            return ($request->expectsJson() || $request->ajax())
                ? response()->json(['message' => 'Unauthenticated.', 'login_url' => route('login')], 401)
                : redirect()->guest(route('login'));
        }
        return $next($request);
    }
}
