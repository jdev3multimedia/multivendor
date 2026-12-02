@extends('panels.layout')

@section('content')
    @php
        $payload = [
            'csrf' => csrf_token(),
            'currency' => $planCurrency ?? ($currentTenant->currency_code ?? 'INR'),
            'storeUrl' => route('admin.plans.store'),
            'error' => session('error'),
            'packages' => collect($packageCards ?? [])->map(fn ($plan) => [
                'id' => (string) $plan->id,
                'name' => $plan->name,
                'description' => (string) ($plan->description ?? ''),
                'price' => $plan->priceLabel(),
                'priceInput' => number_format(((int) $plan->price_minor) / 100, 2, '.', ''),
                'pricing' => $plan->pricing_type ?: 'fixed',
                'commission' => $plan->commission_percent === null ? '' : number_format(((int) $plan->commission_percent) / 100, 2, '.', ''),
                'billing' => $plan->billingLabel(),
                'billingCycle' => $plan->billing_cycle ?: 'monthly',
                'durationDays' => (string) $plan->duration_days,
                'features' => $plan->featureLabel(),
                'active' => (bool) $plan->is_active,
                'maxVendors' => $plan->max_vendors === null ? '' : (string) $plan->max_vendors,
                'maxProducts' => $plan->max_products === null ? '' : (string) $plan->max_products,
                'maxOrders' => $plan->max_orders === null ? '' : (string) $plan->max_orders,
                'maxItems' => $plan->max_items === null ? '' : (string) $plan->max_items,
                'featureItems' => $plan->featureItems(),
                'selfDelivery' => (bool) $plan->self_delivery,
                'pos' => (bool) $plan->pos_enabled,
                'updateUrl' => route('admin.plans.update', $plan),
                'statusUrl' => route('admin.plans.status', $plan),
                'deleteUrl' => route('admin.plans.delete', $plan),
            ])->values(),
        ];
    @endphp
    <div id="plans-app"></div>
    <script type="application/json" id="plans-payload">@json($payload)</script>
@endsection
