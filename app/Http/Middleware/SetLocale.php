<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Language travels in the address (?lang=sw), so no cookie is needed. */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        app()->setLocale($request->query('lang') === 'sw' ? 'sw' : 'en');

        return $next($request);
    }
}
