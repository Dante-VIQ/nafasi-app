<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\ApiKey;
use Illuminate\Http\Request;

class VerifyApiKey
{
    public function handle(Request $request, Closure $next)
    {
        $key = $request->header('X-API-Key') ?? $request->bearerToken();

        if (empty($key)) {
            return response()->json(['error' => 'API key required.'], 401);
        }

        $hash = hash('sha256', $key);
        $apiKey = ApiKey::where('key_hash', $hash)
            ->where('status', 'active')
            ->first();

        if (!$apiKey) {
            return response()->json(['error' => 'Invalid API key.'], 401);
        }

        // Check expiry
        if ($apiKey->expires_at && $apiKey->expires_at->isPast()) {
            return response()->json(['error' => 'API key expired.'], 401);
        }

        // Track usage
        $this->trackUsage($apiKey);

        // Attach the API key to the request for later use
        $request->attributes->add(['api_key' => $apiKey]);

        return $next($request);
    }

    /**
     * Track daily usage.
     */
    protected function trackUsage(ApiKey $apiKey): void
    {
        $today = now()->toDateString();

        if ($apiKey->request_date?->toDateString() !== $today) {
            $apiKey->update([
                'requests_today' => 1,
                'request_date'   => $today,
                'last_used_at'   => now(),
            ]);
        } else {
            $apiKey->increment('requests_today');
            $apiKey->update(['last_used_at' => now()]);
        }
    }
}