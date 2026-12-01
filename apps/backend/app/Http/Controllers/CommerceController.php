<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLog;
use App\Domain\Checkout\CheckoutService;
use App\Domain\Orders\FulfilmentService;
use App\Domain\Inventory\InventoryService;
use App\Domain\Stores\Models\Branch;
use App\Domain\Promotions\Models\Banner;
use App\Domain\Promotions\Models\Campaign;
use App\Domain\Promotions\Models\Coupon;
use App\Support\Money;
use App\Domain\Delivery\Models\DeliveryAssignment;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderSuborder;
use App\Domain\Payments\Models\Payment;
use App\Domain\Products\Models\Product;
use App\Domain\Delivery\Models\Rider;
use App\Domain\Subscriptions\Models\SubscriptionPlan;
use App\Domain\Subscriptions\Models\SubscriptionSetting;
use App\Domain\Support\Models\SupportTicket;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Subscriptions\Models\TenantSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class CommerceController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly CheckoutService $checkout,
        private readonly FulfilmentService $fulfilment,
    ) {}

    public function receive(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'branch_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
            'qty' => ['required', 'integer', 'min:1'],
        ]);
        $this->ownedBranch($tenant->id, (int) $data['branch_id'], $request);
        $this->ownedProduct($tenant->id, (int) $data['product_id'], $request);
        $this->inventory->receive($tenant->id, (int) $data['branch_id'], (int) $data['product_id'], (int) $data['qty']);
        AuditLog::record($request, 'inventory.received', 'product', (int) $data['product_id'], $tenant->id);

        return back();
    }

    public function capture(Request $request, Order $order): RedirectResponse
    {
        $tenant = $this->tenant($request);
        if ($order->tenant_id !== $tenant->id) {
            abort(404);
        }
        try {
            $this->checkout->capture($order->payment);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }
        AuditLog::record($request, 'payment.captured', 'order', $order->id, $tenant->id);

        return back();
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $tenant = $this->tenant($request);
        if ($order->tenant_id !== $tenant->id) {
            abort(404);
        }
        $vendor = $request->attributes->get('panel_vendor');
        if ($vendor && ! $order->suborders()->where('vendor_id', $vendor->id)->exists()) {
            abort(404);
        }
        try {
            $this->checkout->cancel($order);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back();
    }

    public function advanceFulfilment(Request $request, OrderSuborder $suborder): RedirectResponse
    {
        $tenant = $this->tenant($request);
        if ($suborder->tenant_id !== $tenant->id) {
            abort(404);
        }
        $vendor = $request->attributes->get('panel_vendor');
        if ($vendor && $suborder->vendor_id !== $vendor->id) {
            abort(404);
        }
        try {
            $this->fulfilment->advance($suborder);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }
        AuditLog::record($request, 'suborder.fulfilment_advanced', 'order_suborder', $suborder->id, $tenant->id);

        return back();
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'value' => ['required', 'integer', 'min:1', 'max:100'],
            'funding' => ['required', 'in:platform,vendor'],
        ]);
        Coupon::query()->create([
            'tenant_id' => $tenant->id,
            'code' => strtoupper($data['code']),
            'type' => 'percent',
            'value' => $data['value'],
            'funding' => $data['funding'],
            'active' => true,
        ]);

        return redirect()->route('admin.page', 'coupons');
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'budget' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'currency_code' => ['required', 'exists:currencies,code'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
        Campaign::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $data['name'],
            'budget_minor' => Money::toMinor($data['budget']),
            'currency_code' => $data['currency_code'],
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'status' => 'draft',
        ]);

        return redirect()->route('admin.page', 'campaigns');
    }

    public function campaignStatus(Request $request, Campaign $campaign): RedirectResponse
    {
        $tenant = $this->tenant($request);
        if ($campaign->tenant_id !== $tenant->id) {
            abort(404);
        }
        $data = $request->validate([
            'status' => ['required', 'in:draft,active,ended'],
        ]);
        $campaign->update(['status' => $data['status']]);

        return back();
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'link' => ['nullable', 'string', 'max:255'],
        ]);
        Banner::query()->create([
            'tenant_id' => $tenant->id,
            'title' => $data['title'],
            'link' => $data['link'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.page', 'ads');
    }

    public function storePlan(Request $request): RedirectResponse
    {
        if (! $request->user()->is_platform_admin) {
            abort(403);
        }
        $data = $this->packageInput($request);
        SubscriptionPlan::query()->create($data + ['currency_code' => 'INR']);

        return redirect()->route('admin.page', 'plans');
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        if (! $request->user()->is_platform_admin) {
            abort(403);
        }
        $plan->update($this->packageInput($request));

        return redirect()->route('admin.page', 'plans');
    }

    public function planStatus(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        if (! $request->user()->is_platform_admin) {
            abort(403);
        }
        $plan->update(['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.page', 'plans');
    }

    public function updateSubscriptionSetting(Request $request): RedirectResponse
    {
        if (! $request->user()->is_platform_admin) {
            abort(403);
        }
        $section = $request->string('section')->toString();
        $settings = SubscriptionSetting::current();
        if ($section === 'trial') {
            $data = $request->validate([
                'trial_days' => ['required', 'integer', 'min:1', 'max:3650'],
            ]);
            $settings->update([
                'trial_enabled' => $request->boolean('trial_enabled'),
                'trial_days' => $data['trial_days'],
            ]);
        } elseif ($section === 'warning') {
            $data = $request->validate([
                'warning_days' => ['required', 'integer', 'min:1', 'max:365'],
                'warning_message' => ['required', 'string', 'max:180'],
            ]);
            $settings->update($data);
        } else {
            $data = $request->validate([
                'return_after_percent' => ['required', 'integer', 'min:0', 'max:100'],
            ]);
            $settings->update($data);
        }

        return redirect()->route('admin.page', 'billing');
    }

    /**
     * @return array{name: string, price_minor: int, duration_days: int, is_active: bool}
     */
    private function packageInput(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'price' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $price = (string) $data['price'];
        $minor = str_contains($price, '.') ? \App\Support\Money::toMinor($price) : ((int) $price) * 100;

        return [
            'name' => $data['name'],
            'price_minor' => $minor,
            'duration_days' => $data['duration_days'],
            'is_active' => $request->boolean('is_active'),
        ];
    }

    public function subscribe(Request $request): RedirectResponse
    {
        if (! $request->user()->is_platform_admin) {
            abort(403);
        }
        $tenant = $this->tenant($request);
        $data = $request->validate(['subscription_plan_id' => ['required', 'integer']]);
        $plan = SubscriptionPlan::query()->findOrFail($data['subscription_plan_id']);
        TenantSubscription::query()->create([
            'tenant_id' => $tenant->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'ends_at' => now()->addDays($plan->duration_days),
        ]);

        return back();
    }

    public function storeRider(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:30'],
        ]);
        $vendor = $request->attributes->get('panel_vendor');
        Rider::query()->create([
            'tenant_id' => $tenant->id,
            'vendor_id' => $vendor?->id,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'status' => 'active',
            'api_token' => bin2hex(random_bytes(16)),
        ]);

        return redirect()->route($vendor ? 'vendor.page' : 'admin.page', 'riders');
    }

    public function assignRider(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'order_suborder_id' => ['required', 'integer'],
            'rider_id' => ['required', 'integer'],
        ]);
        $suborder = OrderSuborder::query()->where('tenant_id', $tenant->id)->findOrFail($data['order_suborder_id']);
        $rider = Rider::query()->where('tenant_id', $tenant->id)->findOrFail($data['rider_id']);
        DeliveryAssignment::query()->create([
            'order_suborder_id' => $suborder->id,
            'rider_id' => $rider->id,
            'status' => 'offered',
        ]);

        return back();
    }

    public function closeTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $tenant = $this->tenant($request);
        if ($ticket->tenant_id !== $tenant->id) {
            abort(404);
        }
        $ticket->update(['status' => 'closed']);

        return back();
    }

    private function tenant(Request $request)
    {
        $tenant = $request->attributes->get('panel_tenant');
        if ($tenant === null && $request->user()?->is_platform_admin) {
            $tenant = Tenant::defaultForAdmin();
        }
        if ($tenant === null) {
            abort(403);
        }

        return $tenant;
    }

    private function ownedBranch(int $tenantId, int $branchId, Request $request): void
    {
        $branch = Branch::query()->where('tenant_id', $tenantId)->find($branchId);
        $vendor = $request->attributes->get('panel_vendor');
        if ($branch === null || ($vendor && $branch->vendor_id !== $vendor->id)) {
            abort(404);
        }
    }

    private function ownedProduct(int $tenantId, int $productId, Request $request): void
    {
        $product = Product::query()->where('tenant_id', $tenantId)->find($productId);
        $vendor = $request->attributes->get('panel_vendor');
        if ($product === null || ($vendor && $product->vendor_id !== $vendor->id)) {
            abort(404);
        }
    }
}
