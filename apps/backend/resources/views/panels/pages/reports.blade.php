@extends('panels.layout')

@section('content')
    <x-ui.page-header title="Reports" icon="reports" />
    <section class="stat-grid">
        <article class="stat-card"><header><p>Orders</p></header><p class="stat-value">{{ number_format($report['orders']) }}</p></article>
        <article class="stat-card"><header><p>Paid orders</p></header><p class="stat-value">{{ number_format($report['paid']) }}</p></article>
        <article class="stat-card"><header><p>Stores</p></header><p class="stat-value">{{ number_format($report['stores']) }}</p><p class="stat-hint">{{ $report['pending_stores'] }} pending approval</p></article>
        <article class="stat-card"><header><p>Open tickets</p></header><p class="stat-value">{{ number_format($report['open_tickets']) }}</p></article>
        <article class="stat-card"><header><p>Campaigns</p></header><p class="stat-value">{{ number_format($report['campaigns']) }}</p></article>
    </section>
    <section class="card">
        <h2>Paid totals</h2>
        <x-ui.table>
            <thead><tr><th>Currency</th><th>Orders</th><th>Total</th></tr></thead>
            <tbody>
                @forelse ($report['paid_by_currency'] as $row)
                    <tr>
                        <td>{{ $row->currency_code }}</td>
                        <td>{{ $row->orders_count }}</td>
                        <td>{{ \App\Support\Money::format((int) $row->total_minor, $row->currency_code) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">No paid orders yet.</td></tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </section>
@endsection
