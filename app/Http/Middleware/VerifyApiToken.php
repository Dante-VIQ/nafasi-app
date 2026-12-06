<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('X-API-Key') ?? $request->bearerToken();

        $validTokens = explode(',', env('PUBLIC_API_TOKENS', ''));

        if (empty($token) || !in_array($token, $validTokens)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Invalid API token.',
            ], 401);
        }

        return $next($request);
    }
}