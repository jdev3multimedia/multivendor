@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Settlements',
        'rows' => $settlements,
    ])
    <p class="zone-note">Each row is a recorded settlement for a payee and period.</p>
    <x-ui.table>
        <thead><tr><th>Payee</th><th>Period</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($settlements as $settlement)
                <tr>
                    <td><span class="order-id">{{ $settlement->payee_type }} #{{ $settlement->payee_id }}</span></td>
                    <td>{{ $settlement->period_start?->format('M j, Y') }} – {{ $settlement->period_end?->format('M j, Y') }}</td>
                    <td>{{ \App\Support\Money::format($settlement->amount_minor, $settlement->currency_code) }}</td>
                    <td><span class="pill">{{ $settlement->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4">No settlements are recorded yet.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $settlements])
@endsection
