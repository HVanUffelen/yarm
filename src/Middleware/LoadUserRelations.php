<?php

namespace Yarm\Yarm\Middleware;

use Closure;
use Illuminate\Http\Request;
use Yarm\Yarm\Services\ExtensionRegistry;

class LoadUserRelations
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()) {
            $relations = array_merge(
                ['roles', 'options', 'groupsPivot'],
                app(ExtensionRegistry::class)->relations()
            );
            $request->user()->loadMissing(array_values(array_unique($relations)));
        }

        return $next($request);
    }
}
