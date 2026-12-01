@extends('panels.layout')

@section('content')
    <x-ui.page-header title="Subscribers" icon="subscribers" :count="$rows->total()" />
    <div class="zone-metrics">
        <article><div><p>Total subscribers</p><strong>{{ $subscriberStats['total'] }}</strong></div></article>
        <article><div><p>Active</p><strong>{{ $subscriberStats['active'] }}</strong></div></article>
        <article><div><p>Expired</p><strong>{{ $subscriberStats['expired'] }}</strong></div></article>
        <article><div><p>Expiring soon</p><strong>{{ $subscriberStats['expiring'] }}</strong></div></article>
    </div>
    <p class="zone-intro">Total earning {{ \App\Support\Money::format($subscriberEarnings['total'], 'INR') }}. This month {{ \App\Support\Money::format($subscriberEarnings['month'], 'INR') }}.</p>
    <section class="card module-list">
        <div class="module-bar">
            <strong>Subscriber list</strong>
            <form method="get" action="{{ route('admin.page', 'subscribers') }}">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name or package">
            </form>
        </div>
        <table class="module-table">
            <thead>
                <tr>
                    <th>Subscriber</th>
                    <th>Package</th>
                    <th>Price</th>
                    <th>Expires</th>
                    <th>Trial</th>
                    <th>Cancelled</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($subscribers as $subscription)
                    <tr>
                        <td>{{ $subscription->tenant->name ?? '—' }}</td>
                        <td>{{ $subscription->plan->name ?? '—' }}</td>
                        <td>{{ $subscription->plan ? \App\Support\Money::format((int) $subscription->plan->price_minor, $subscription->plan->currency_code) : '—' }}</td>
                        <td>{{ $subscription->ends_at?->timezone(config('app.timezone'))->format('M j, Y') ?? '—' }}</td>
                        <td>{{ $subscription->is_trial ? 'Yes' : 'No' }}</td>
                        <td>{{ $subscription->cancelled_at ? 'Yes' : 'No' }}</td>
                        <td>{{ $subscription->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No subscribers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
