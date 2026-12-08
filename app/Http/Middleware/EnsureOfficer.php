<?php

namespace App\Http\Middleware;

use App\Nafasi\Missing;
use Closure;
use Illuminate\Http\Request;

class EnsureOfficer
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(Missing::enabled() && $request->user()?->isOfficer(), 403);

        return $next($request);
    }
}
