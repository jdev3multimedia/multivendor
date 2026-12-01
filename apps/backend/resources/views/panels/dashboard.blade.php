@extends('panels.layout')

@section('content')
    <x-ui.page-header :title="$moduleName ? $moduleName : 'Dashboard'" icon="dashboard" />

    @if (count($metrics))
        <section class="stat-grid">
            @foreach ($metrics as $metric)
                <article class="stat-card">
                    <header>
                        <p>{{ $metric['label'] }}</p>
                        @if (array_key_exists('trend', $metric) && $metric['trend'] !== null)
                            <span class="trend {{ $metric['trend'] < 0 ? 'down' : 'up' }}">{{ $metric['trend'] > 0 ? '+' : '' }}{{ $metric['trend'] }}%</span>
                        @elseif (array_key_exists('trend', $metric))
                            <span class="trend">New</span>
                        @endif
                    </header>
                    <p class="stat-value">{{ number_format($metric['value']) }}</p>
                    @if (!empty($metric['hint']))
                        <p class="stat-hint">{{ $metric['hint'] }}</p>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    @if ($series !== [])
        @php
            $width = 640;
            $height = 180;
            $max = max(1, collect($series)->max('value'));
            $last = max(count($series) - 1, 1);
            $coords = [];
            foreach ($series as $index => $point) {
                $coords[] = [
                    round(($index / $last) * $width, 1),
                    round($height - (($point['value'] / $max) * ($height - 20)) - 8, 1),
                ];
            }
            $line = collect($coords)->map(fn (array $point) => $point[0].','.$point[1])->implode(' ');
            $area = '0,'.$height.' '.$line.' '.$width.','.$height;
            $labels = array_values(array_unique([
                $series[0]['label'],
                $series[(int) floor($last / 2)]['label'],
                $series[$last]['label'],
            ]));
        @endphp
        <section class="chart-card">
            <header>
                <div>
                    <h2>Orders</h2>
                    <p>Orders placed over the last {{ $range === 90 ? '3 months' : $range.' days' }}.</p>
                </div>
                <nav class="range-tabs" aria-label="Chart range">
                    @foreach ([90 => 'Last 3 months', 30 => 'Last 30 days', 7 => 'Last 7 days'] as $days => $label)
                        <a class="{{ $range === $days ? 'is-active' : '' }}" href="{{ request()->fullUrlWithQuery(['range' => $days, 'page' => null]) }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </header>
            <svg class="area-chart" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="Orders chart">
                <defs>
                    <linearGradient id="order-fill" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#303030" stop-opacity="0.28" />
                        <stop offset="100%" stop-color="#303030" stop-opacity="0.02" />
                    </linearGradient>
                </defs>
                <polygon points="{{ $area }}" fill="url(#order-fill)" />
                <polyline points="{{ $line }}" fill="none" stroke="#303030" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />
            </svg>
            <div class="chart-labels">
                @foreach ($labels as $label)<span>{{ $label }}</span>@endforeach
            </div>
        </section>
    @endif

    @if (!empty($steps))
        <section class="journey">
            @foreach ($steps as $step)
                <a class="journey-step" href="{{ $step['href'] }}">
                    <span>Step {{ $step['number'] }}</span>
                    <h2>{{ $step['title'] }}</h2>
                    <p>{{ $step['detail'] }}</p>
                    <strong>{{ $step['metric'] }}</strong>
                </a>
            @endforeach
        </section>
    @endif

    @if ($orders)
        <section class="index">
            <div class="table-bar">
                <h2>Recent orders</h2>
            </div>
            <x-ui.table>
                <thead>
                    <tr><th>Order</th><th>Customer</th><th>Status</th><th>Total</th><th>Placed</th></tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><span class="order-id">{{ $order->number }}</span></td>
                            <td>{{ $order->customer_name ?: '—' }}</td>
                            <td>
                                <x-ui.pill :tone="in_array($order->status, ['paid', 'fulfilled', 'completed'], true) ? 'on' : ($order->status === 'cancelled' ? 'off' : 'pending')">{{ str_replace('_', ' ', $order->status) }}</x-ui.pill>
                            </td>
                            <td>{{ \App\Support\Money::format($order->total_minor, $order->currency_code) }}</td>
                            <td>{{ $order->created_at?->timezone(config('app.timezone'))->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No orders in this marketplace yet.</td></tr>
                    @endforelse
                </tbody>
            </x-ui.table>
            <x-ui.pager :rows="$orders" />
        </section>
    @elseif ($panel === 'vendor')
        <x-ui.card>
            <p>You are signed in to <strong>{{ $currentVendor->name }}</strong>. Orders, stock, and payouts for this store are in the sections on the left.</p>
        </x-ui.card>
    @endif
@endsection
