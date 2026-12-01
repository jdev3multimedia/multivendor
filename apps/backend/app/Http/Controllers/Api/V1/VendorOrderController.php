<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Orders\Models\OrderSuborder;
use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Tenants\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VendorOrderController
{
    public function index(Request $request, TenantContext $context): JsonResponse
    {
        $tenant = $context->get();
        $membership = TenantMembership::query()
            ->where('user_id', $request->user()->id)
            ->where('tenant_id', $tenant->id)
            ->where('role', 'vendor')
            ->first();
        if ($membership === null) {
            abort(403);
        }

        $rows = OrderSuborder::query()->where('tenant_id', $tenant->id)->where('vendor_id', $membership->vendor_id)->latest('id')->get(['id', 'status', 'total_minor']);

        return response()->json(['data' => $rows]);
    }
}
