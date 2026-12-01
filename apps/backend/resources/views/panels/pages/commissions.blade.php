@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Commissions',
        'rows' => $commissions,
    ])
    <x-ui.table>
        <thead><tr><th>Order</th><th>Store</th><th>Rate</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($commissions as $commission)
                <tr>
                    <td><span class="order-id">{{ $commission->order->number ?? '—' }}</span></td>
                    <td>{{ $commission->vendor->name ?? '—' }}</td>
                    <td>{{ number_format($commission->rate_bps / 100, 2) }}%</td>
                    <td>{{ \App\Support\Money::format($commission->amount_minor, $commission->currency_code) }}</td>
                    <td><span class="pill">{{ $commission->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5">No commissions are recorded yet.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $commissions])
@endsection
