@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Ledger',
    ])
    <x-ui.table>
        <thead><tr><th>Account</th><th>Direction</th><th>Amount</th></tr></thead>
        <tbody>
            @forelse ($entries as $entry)
                <tr>
                    <td><span class="order-id">{{ $entry->account }}</span></td>
                    <td><span class="pill">{{ $entry->direction }}</span></td>
                    <td>{{ \App\Support\Money::format($entry->amount_minor, $entry->currency_code) }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No ledger entries match this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $entries])
@endsection
