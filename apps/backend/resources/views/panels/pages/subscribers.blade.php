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
            'listTitle' => 'Subscriber list',
            'emptyTitle' => 'No subscribers yet.',
            'subscribers' => collect($rows)->map(function ($subscription) use ($statusOf) {
                $status = $statusOf($subscription);

                return [
                    'id' => (string) $subscription->id,
                    'marketplace' => $subscription->tenant->name ?? '—',
                    'plan' => $subscription->plan->name ?? '—',
                    'price' => $subscription->plan ? \App\Support\Money::format((int) $subscription->plan->price_minor, $subscription->plan->currency_code) : '—',
                    'expires' => $subscription->ends_at?->timezone(config('app.timezone'))->format('M j, Y') ?? 'Until cancelled',
                    'trial' => $subscription->is_trial ? 'Yes' : 'No',
                    'status' => $status['label'],
                    'statusKey' => $status['key'],
                ];
            })->values(),
        ];
    @endphp
    <div id="subscriber-list-app"></div>
    <script type="application/json" id="subscriber-list-payload">@json($payload)</script>
@endsection
