<?php

namespace Yarm\Yarm\Middleware;

use Closure;
use Illuminate\Http\Request;

class LoadUserRelations
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()) {
            if (config('bookshelf.bookshelf_present') == true) {
                $request->user()->loadMissing(['roles', 'options', 'shelfBooks', 'groupsPivot']);
            } else {
                $request->user()->loadMissing(['roles', 'options', 'groupsPivot']);
            }
        }

        return $next($request);
    }
}
