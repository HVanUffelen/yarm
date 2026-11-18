<?php

namespace Yarm\Yarm\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureWebUserEnabled
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user || in_array($user->enabled, ['true', true, 1, '1'], true)) {
            return $next($request);
        }

        // Disabling an account must also stop sessions established before the
        // account was disabled, rather than only preventing the next login.
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'User account is disabled'], 403);
        }
        return redirect()->route('login')->withErrors([
            'email' => __('Your account is disabled. Please contact an administrator.'),
        ]);
    }
}
