@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Invoices',
        'rows' => $invoices,
    ])
    <x-ui.table>
        <thead><tr><th>Number</th><th>Store</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td><span class="order-id">{{ $invoice->number }}</span></td>
                    <td>{{ $invoice->vendor->name ?? '—' }}</td>
                    <td>{{ \App\Support\Money::format($invoice->total_minor, $invoice->currency_code) }}</td>
                    <td><span class="pill">{{ $invoice->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4">No invoices are recorded yet.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $invoices])
@endsection
