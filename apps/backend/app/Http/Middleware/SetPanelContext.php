<?php

namespace App\Http\Middleware;

use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Stores\Models\Vendor;
use App\Domain\Tenants\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetPanelContext
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next, string $panel): Response
    {
        $user = $request->user();
        $tenant = null;
        $vendor = null;

        if ($panel === 'admin' && $user->is_platform_admin) {
            $selected = session('acting_tenant_id');
            if ($selected) {
                $tenant = Tenant::query()->where('id', $selected)->where('status', 'active')->first();
            }
        }

        if ($panel === 'admin' && ! $user->is_platform_admin) {
            $membership = TenantMembership::query()
                ->where('user_id', $user->id)
                ->where('role', 'tenant_admin')
                ->first();
            $tenant = $membership?->tenant;
            if ($tenant === null || $tenant->status !== 'active') {
                abort(403);
            }
        }

        if ($panel === 'vendor') {
            $membership = TenantMembership::query()
                ->where('user_id', $user->id)
                ->where('role', 'vendor')
                ->whereNotNull('vendor_id')
                ->first();
            $tenant = $membership?->tenant;
            $vendor = $membership
                ? Vendor::query()->where('id', $membership->vendor_id)->where('tenant_id', $membership->tenant_id)->first()
                : null;
            if ($tenant === null || $vendor === null) {
                abort(403);
            }
        }

        if ($tenant) {
            $this->context->set($tenant);
        } else {
            $this->context->clear();
        }

        View::share('currentTenant', $tenant);
        View::share('currentVendor', $vendor);
        View::share('panel', $panel);
        $request->attributes->set('panel_tenant', $tenant);
        $request->attributes->set('panel_vendor', $vendor);

        return $next($request);
    }
}
