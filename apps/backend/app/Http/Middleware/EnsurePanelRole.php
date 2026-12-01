<?php

namespace App\Http\Middleware;

use App\Domain\Tenants\Models\TenantMembership;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePanelRole
{
    public function handle(Request $request, Closure $next, string $panel): Response
    {
        $user = $request->user();

        if ($panel === 'admin') {
            $isTenantAdmin = TenantMembership::query()
                ->where('user_id', $user->id)
                ->where('role', 'tenant_admin')
                ->exists();

            if (! $user->is_platform_admin && ! $isTenantAdmin) {
                abort(403);
            }
        }

        if ($panel === 'vendor') {
            $isVendor = TenantMembership::query()
                ->where('user_id', $user->id)
                ->where('role', 'vendor')
                ->whereNotNull('vendor_id')
                ->exists();

            if (! $isVendor) {
                abort(403);
            }
        }

        return $next($request);
    }
}
