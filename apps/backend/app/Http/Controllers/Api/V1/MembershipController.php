<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Tenants\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipController
{
    public function index(Request $request, TenantContext $context): JsonResponse
    {
        $tenant = $context->get();

        if ($tenant === null) {
            abort(404, 'Unknown host.');
        }
        $user = $request->user();

        $memberships = TenantMembership::query()
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->get(['id', 'tenant_id', 'user_id', 'role']);

        if ($memberships->isEmpty()) {
            abort(403, 'Not a member of this marketplace.');
        }

        return response()->json([
            'data' => $memberships,
        ]);
    }
}
