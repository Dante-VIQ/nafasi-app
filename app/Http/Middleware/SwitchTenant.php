<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Tenant;

class SwitchTenant
{
    public function handle($request, Closure $next)
    {
        // If a tenant_id is stored in session, initialise it
        if ($tenantId = session('tenant_id')) {
            $tenant = Tenant::find($tenantId);
            if ($tenant) {
                tenancy()->initialize($tenant);
            }
        }

        return $next($request);
    }
}