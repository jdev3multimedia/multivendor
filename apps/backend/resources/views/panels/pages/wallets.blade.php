@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Wallets',
        'rows' => $wallets,
    ])
    <x-ui.table>
        <thead><tr><th>Owner</th><th>Currency</th><th>Credits</th><th>Debits</th></tr></thead>
        <tbody>
            @forelse ($wallets as $wallet)
                <tr>
                    <td><span class="order-id">{{ $wallet->owner_type }} #{{ $wallet->owner_id }}</span></td>
                    <td>{{ $wallet->currency_code }}</td>
                    <td>{{ \App\Support\Money::format((int) $wallet->credits_minor, $wallet->currency_code) }}</td>
                    <td>{{ \App\Support\Money::format((int) $wallet->debits_minor, $wallet->currency_code) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No wallets are recorded yet.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $wallets])
@endsection
