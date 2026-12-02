@extends('panels.layout')

@section('content')
    @php
        $warningDays = (int) ($subscriberWarningDays ?? 7);
        $statusOf = function ($subscription) use ($warningDays) {
            if ($subscription->cancelled_at) {
                return ['key' => 'cancelled', 'label' => 'Cancelled'];
            }
            if ($subscription->ends_at && $subscription->ends_at->lt(now())) {
                return ['key' => 'expired', 'label' => 'Expired'];
            }
            if ($subscription->ends_at && $subscription->ends_at->lte(now()->addDays($warningDays))) {
                return ['key' => 'expiring', 'label' => 'Expiring soon'];
            }
            if ($subscription->status === 'active') {
                return ['key' => 'active', 'label' => 'Active'];
            }

            return ['key' => (string) $subscription->status, 'label' => ucfirst((string) $subscription->status)];
        };
        $rows = $subscribers instanceof \Illuminate\Contracts\Pagination\Paginator ? $subscribers->items() : ($subscribers ?? []);
        $payload = [
            'emptyTitle' => 'No transactions yet.',
            'transactions' => collect($rows)->map(function ($subscription) use ($statusOf) {
                $status = $statusOf($subscription);
                $plan = $subscription->plan;

                return [
                    'id' => (string) $subscription->id,
                    'marketplace' => $subscription->tenant->name ?? '—',
                    'plan' => $plan->name ?? '—',
                    'amount' => $plan ? \App\Support\Money::format((int) $plan->price_minor, $plan->currency_code) : '—',
                    'amountMinor' => $plan ? (int) $plan->price_minor : 0,
                    'currency' => $plan->currency_code ?? 'INR',
                    'date' => $subscription->created_at?->timezone(config('app.timezone'))->format('M j, Y, g:i A') ?? '—',
                    'createdAt' => $subscription->created_at?->toIso8601String(),
                    'status' => $status['label'],
                    'statusKey' => $status['key'],
                ];
            })->values(),
        ];
    @endphp
    <div id="package-transactions-app"></div>
    <script type="application/json" id="package-transactions-payload">@json($payload)</script>
@endsection
