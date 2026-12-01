<?php

namespace App\Domain\Tenants;

use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Models\TenantDomain;

class TenantResolver
{
    /**
     * Resolve a tenant from a validated host. Client-supplied tenant ids are not an input.
     */
    public function fromHost(string $host): ?Tenant
    {
        $host = strtolower(trim($host));

        $domain = TenantDomain::query()
            ->where('host', $host)
            ->where('status', 'active')
            ->first();

        if ($domain === null) {
            return null;
        }

        $tenant = $domain->tenant;

        if ($tenant === null || $tenant->status !== 'active') {
            return null;
        }

        return $tenant;
    }
}
