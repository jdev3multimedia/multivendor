@extends('panels.layout')

@section('content')
    @php
        $warningDays = (int) ($subscriberWarningDays ?? 7);
        $statusLabel = function ($subscription) use ($warningDays) {
            if ($subscription->cancelled_at) {
                return 'Cancelled';
            }
            if ($subscription->ends_at && $subscription->ends_at->lt(now())) {
                return 'Expired';
            }
            if ($subscription->ends_at && $subscription->ends_at->lte(now()->addDays($warningDays))) {
                return 'Expiring soon';
            }
            if ($subscription->status === 'active') {
                return 'Active';
            }

            return ucfirst((string) $subscription->status);
        };
        $payload = [
            'csrf' => csrf_token(),
            'warningDays' => $warningDays,
            'stats' => [
                'total' => (int) ($subscriberStats['total'] ?? 0),
                'active' => (int) ($subscriberStats['active'] ?? 0),
                'expiring' => (int) ($subscriberStats['expiring'] ?? 0),
                'expired' => (int) ($subscriberStats['expired'] ?? 0),
            ],
            'plansUrl' => route('admin.page', 'plans'),
            'subscribersUrl' => route('admin.page', 'subscribers'),
            'transactionsUrl' => route('admin.page', 'package-transactions'),
            'settingsUrl' => route('admin.page', 'billing'),
            'listTitle' => 'Subscriber list',
            'emptyTitle' => 'No subscribers yet.',
            'plans' => collect($overviewPlans ?? [])->map(fn ($plan) => [
                'id' => (string) $plan->id,
                'name' => $plan->name,
                'detail' => $plan->featureLabel(),
                'price' => \App\Support\Money::format((int) $plan->price_minor, $plan->currency_code),
                'billing' => $plan->billingLabel(),
                'active' => (bool) $plan->is_active,
                'statusUrl' => route('admin.plans.status', $plan),
            ])->values(),
            'subscribers' => collect($subscribers instanceof \Illuminate\Contracts\Pagination\Paginator ? $subscribers->items() : ($subscribers ?? []))->map(fn ($subscription) => [
                'id' => (string) $subscription->id,
                'marketplace' => $subscription->tenant->name ?? '—',
                'plan' => $subscription->plan->name ?? '—',
                'amount' => $subscription->plan ? \App\Support\Money::format((int) $subscription->plan->price_minor, $subscription->plan->currency_code) : '—',
                'start' => $subscription->created_at?->timezone(config('app.timezone'))->format('M j, Y') ?? '—',
                'end' => $subscription->ends_at?->timezone(config('app.timezone'))->format('M j, Y') ?? 'Until cancelled',
                'status' => $statusLabel($subscription),
            ])->values(),
        ];
    @endphp
    <div id="subscribers-app"></div>
    <script type="application/json" id="subscribers-payload">@json($payload)</script>
@endsection
