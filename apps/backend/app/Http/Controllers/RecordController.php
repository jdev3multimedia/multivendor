<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLog;
use App\Domain\Customers\Models\Address;
use App\Domain\Orders\Models\Order;
use App\Domain\Products\Models\Product;
use App\Domain\Products\Models\ProductAddon;
use App\Domain\Products\Models\ProductVariation;
use App\Domain\Refunds\Models\Refund;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Stores\Models\Vendor;
use App\Domain\Payments\Models\Withdrawal;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RecordController extends Controller
{
    public function storeAddress(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'line' => ['required', 'string', 'max:160'],
            'city' => ['required', 'string', 'max:80'],
        ]);
        $address = Address::query()->create($data + ['tenant_id' => $tenant->id]);
        AuditLog::record($request, 'address.created', 'address', $address->id, $tenant->id);

        return redirect()->route('admin.page', 'addresses');
    }

    public function storeWithdrawal(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'vendor_id' => ['required', 'integer'],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);
        $vendor = Vendor::query()->where('tenant_id', $tenant->id)->find($data['vendor_id']);
        if ($vendor === null) {
            return back()->withErrors(['vendor_id' => 'Choose a store in this business.'])->withInput();
        }
        $withdrawal = Withdrawal::query()->create([
            'tenant_id' => $tenant->id,
            'vendor_id' => $vendor->id,
            'amount_minor' => $this->minor($data['amount']),
            'currency_code' => 'INR',
            'status' => 'pending',
        ]);
        AuditLog::record($request, 'withdrawal.created', 'withdrawal', $withdrawal->id, $tenant->id);

        return redirect()->route('admin.page', 'withdrawals');
    }

    public function storeRefund(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'order_id' => ['required', 'integer'],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'reason' => ['required', 'string', 'max:180'],
        ]);
        $order = Order::query()->where('tenant_id', $tenant->id)->find($data['order_id']);
        if ($order === null) {
            return back()->withErrors(['order_id' => 'Choose an order in this business.'])->withInput();
        }
        $amount = $this->minor($data['amount']);
        $already = (int) Refund::query()->where('order_id', $order->id)->where('status', '!=', 'rejected')->sum('amount_minor');
        if ($amount < 1 || $already + $amount > $order->total_minor) {
            return back()->withErrors(['amount' => 'The refund is larger than the amount still on the order.'])->withInput();
        }
        $refund = Refund::query()->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'amount_minor' => $amount,
            'currency_code' => $order->currency_code,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);
        AuditLog::record($request, 'refund.created', 'refund', $refund->id, $tenant->id);

        return redirect()->route('admin.page', 'refunds');
    }

    public function storeAddon(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:80'],
            'price' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);
        $product = Product::query()->where('tenant_id', $tenant->id)->find($data['product_id']);
        if ($product === null) {
            return back()->withErrors(['product_id' => 'Choose a product in this business.'])->withInput();
        }
        $addon = ProductAddon::query()->create([
            'tenant_id' => $tenant->id,
            'product_id' => $product->id,
            'name' => $data['name'],
            'price_minor' => $this->minor($data['price']),
            'currency_code' => $product->currency_code,
            'is_active' => true,
        ]);
        AuditLog::record($request, 'addon.created', 'product_addon', $addon->id, $tenant->id);

        return redirect()->route('admin.page', 'product-addons');
    }

    public function storeVariation(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:80'],
            'sku' => ['required', 'string', 'max:40'],
            'price' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);
        $product = Product::query()->where('tenant_id', $tenant->id)->find($data['product_id']);
        if ($product === null) {
            return back()->withErrors(['product_id' => 'Choose a product in this business.'])->withInput();
        }
        if (ProductVariation::query()->where('product_id', $product->id)->where('sku', $data['sku'])->exists()) {
            return back()->withErrors(['sku' => 'That SKU is already used on this product.'])->withInput();
        }
        $variation = ProductVariation::query()->create([
            'tenant_id' => $tenant->id,
            'product_id' => $product->id,
            'name' => $data['name'],
            'sku' => $data['sku'],
            'price_minor' => $this->minor($data['price']),
            'currency_code' => $product->currency_code,
        ]);
        AuditLog::record($request, 'variation.created', 'product_variation', $variation->id, $tenant->id);

        return redirect()->route('admin.page', 'product-variations');
    }

    private function tenant(Request $request): Tenant
    {
        $tenant = $request->attributes->get('panel_tenant') ?? ($request->user()?->is_platform_admin ? Tenant::defaultForAdmin() : null);
        abort_unless($tenant !== null, 403);

        return $tenant;
    }

    private function minor(string $amount): int
    {
        return str_contains($amount, '.') ? Money::toMinor($amount) : ((int) $amount) * 100;
    }
}
