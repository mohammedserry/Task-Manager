<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var string|null $tenantSlug */
        $tenantSlug = $request->header('X-Tenant') ?? $request->query('tenant');

        if (!$tenantSlug) {
            return response()->json(['message' => 'Tenant identifier required'], 400);
        }

        /** @var Tenant|null $tenant */
        $tenant = Cache::remember("tenant:{$tenantSlug}", 300, function () use ($tenantSlug): ?Tenant {
            return Tenant::where('slug', $tenantSlug)->where('is_active', true)->first();
        });

        if (!$tenant) {
            return response()->json(['message' => 'Tenant not found or inactive'], 404);
        }

        app()->instance('currentTenant', $tenant);
        $request->merge(['tenant_id' => $tenant->id]);

        return $next($request);
    }
}
