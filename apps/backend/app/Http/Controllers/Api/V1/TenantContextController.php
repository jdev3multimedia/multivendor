<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tenants\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenantContextController
{
    public function __invoke(Request $request, TenantContext $context): JsonResponse
    {
        $tenant = $context->get();

        return response()->json([
            'tenant_id' => $tenant?->id,
            'slug' => $tenant?->slug,
            'name' => $tenant?->name,
            'host' => $request->getHost(),
        ]);
    }
}
