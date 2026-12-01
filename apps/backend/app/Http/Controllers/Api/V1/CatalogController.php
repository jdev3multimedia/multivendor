<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Checkout\CheckoutService;
use App\Domain\Orders\Models\OrderSuborder;
use App\Domain\Products\Models\Product;
use App\Domain\Delivery\Models\Rider;
use App\Domain\Tenants\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class CatalogController
{
    public function __construct(private readonly CheckoutService $checkout) {}

    public function index(TenantContext $context): JsonResponse
    {
        $tenant = $context->get();
        $products = Product::query()->where('tenant_id', $tenant->id)->where('status', 'published')->get(['id', 'name', 'sku', 'price_minor', 'currency_code']);

        return response()->json(['data' => $products]);
    }

    public function checkout(Request $request, TenantContext $context): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'branch_id' => ['required', 'integer'],
            'qty' => ['required', 'integer', 'min:1'],
            'customer_name' => ['required', 'string'],
            'customer_email' => ['required', 'email'],
            'coupon_code' => ['nullable', 'string'],
            'idempotency_key' => ['required', 'string', 'max:80'],
        ]);

        try {
            $order = $this->checkout->place($context->get(), $data);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['number' => $order->number, 'status' => $order->status], 201);
    }
}
