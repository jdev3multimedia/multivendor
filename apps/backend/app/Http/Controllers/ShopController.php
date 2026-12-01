<?php

namespace App\Http\Controllers;

use App\Domain\Checkout\CheckoutService;
use App\Domain\Stores\Models\Branch;
use App\Domain\Products\Models\Product;
use App\Domain\Support\Models\SupportTicket;
use App\Domain\Tenants\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ShopController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    public function show(string $slug): View
    {
        $tenant = Tenant::query()->where('slug', $slug)->where('status', 'active')->firstOrFail();
        $products = Product::query()->where('tenant_id', $tenant->id)->where('status', 'published')->get();
        $branches = Branch::query()->where('tenant_id', $tenant->id)->where('status', 'active')->get();

        return view('shop.show', compact('tenant', 'products', 'branches'));
    }

    public function checkout(Request $request, string $slug): RedirectResponse
    {
        $tenant = Tenant::query()->where('slug', $slug)->where('status', 'active')->firstOrFail();
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'branch_id' => ['required', 'integer'],
            'qty' => ['required', 'integer', 'min:1'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email'],
            'coupon_code' => ['nullable', 'string'],
            'idempotency_key' => ['required', 'string', 'max:80'],
        ]);

        try {
            $order = $this->checkout->place($tenant, $data);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['checkout' => $exception->getMessage()])->withInput();
        }

        return redirect()->route('shop.show', $slug)->with('order_number', $order->number);
    }

    public function ticket(Request $request, string $slug): RedirectResponse
    {
        $tenant = Tenant::query()->where('slug', $slug)->where('status', 'active')->firstOrFail();
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:2000'],
            'requester_email' => ['required', 'email'],
        ]);
        SupportTicket::query()->create([
            'tenant_id' => $tenant->id,
            'subject' => $data['subject'],
            'body' => $data['body'],
            'requester_email' => $data['requester_email'],
            'status' => 'open',
        ]);

        return back();
    }
}
