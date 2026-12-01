@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => match ($pageKey) {
            'suborders' => 'Vendor suborders',
            'cancellations' => 'Cancellations',
            default => 'Orders',
        },
        'rows' => ($pageKey === 'suborders' || $panel === 'vendor') ? $suborders : $orders,
        'metrics' => $metrics ?? [],
        'secondary' => $panel === 'admin' && $pageKey === 'parent-orders' ? '<a class="btn btn-secondary" href="'.e(request()->fullUrlWithQuery(['export' => 'csv'])).'">Export</a>' : null,
        'tabs' => $pageKey === 'parent-orders' ? [
            ['label' => 'All', 'status' => ''],
            ['label' => 'Unpaid', 'status' => 'pending_payment'],
            ['label' => 'Paid', 'status' => 'paid'],
            ['label' => 'Cancelled', 'status' => 'cancelled'],
        ] : [],
    ])
    @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
    <x-ui.table>
        <thead>
            <tr>
                <th>Order</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Store</th>
                <th>Total</th>
                <th>Payment status</th>
                <th>Fulfilment status</th>
                <th>Items</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @if ($pageKey === 'suborders' || $panel === 'vendor')
                @foreach ($suborders as $suborder)
                    <tr>
                        <td><span class="order-id">{{ $suborder->order->number }}</span></td>
                        <td>{{ $suborder->created_at?->format('M j, g:i a') }}</td>
                        <td>{{ $suborder->order->customer_name }}</td>
                        <td>{{ $suborder->vendor->name ?? '—' }}</td>
                        <td>{{ \App\Support\Money::format($suborder->total_minor, $suborder->order->currency_code) }}</td>
                        <td><x-ui.pill :tone="$suborder->order->status === 'pending_payment' ? 'pending' : ($suborder->order->status === 'cancelled' ? 'warn' : 'default')">{{ $suborder->order->status === 'pending_payment' ? 'Payment pending' : ($suborder->order->status === 'cancelled' ? 'Cancelled' : 'Paid') }}</x-ui.pill></td>
                        <td><x-ui.pill tone="warn">{{ str_replace('_', ' ', $suborder->status) }}</x-ui.pill></td>
                        <td>{{ $suborder->items->sum('qty') }} {{ $suborder->items->sum('qty') === 1 ? 'item' : 'items' }}</td>
                        <td class="row-actions">
                            @if ($suborder->order->status === 'pending_payment')
                                <form method="post" action="{{ route(($panel === 'vendor' ? 'vendor' : 'admin').'.orders.cancel', $suborder->order) }}">@csrf<button class="btn btn-secondary" type="submit">Cancel</button></form>
                            @endif
                            @php $next = \App\Domain\Orders\FulfilmentService::next($suborder->status); @endphp
                            @if ($next)
                                <form method="post" action="{{ route(($panel === 'vendor' ? 'vendor' : 'admin').'.suborders.fulfil', $suborder) }}">@csrf<button class="btn btn-primary" type="submit">{{ str_replace('_', ' ', $next) }}</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                @if ($suborders->count() === 0)
                    <tr><td colspan="9">No orders match this view.</td></tr>
                @endif
            @else
                @foreach ($orders as $order)
                    @php
                        $suborder = $order->suborders->first();
                        $next = $suborder ? \App\Domain\Orders\FulfilmentService::next($suborder->status) : null;
                        $qty = $order->suborders->sum(fn ($row) => $row->items->sum('qty'));
                    @endphp
                    <tr>
                        <td><span class="order-id">{{ $order->number }}</span></td>
                        <td>{{ $order->created_at?->timezone(config('app.timezone'))->format('M j, g:i a') }}</td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ $suborder?->vendor?->name ?? '—' }}</td>
                        <td>{{ \App\Support\Money::format($order->total_minor, $order->currency_code) }}</td>
                        <td><x-ui.pill :tone="$order->status === 'pending_payment' ? 'pending' : ($order->status === 'cancelled' ? 'warn' : 'default')">{{ $order->status === 'pending_payment' ? 'Payment pending' : ($order->status === 'cancelled' ? 'Cancelled' : 'Paid') }}</x-ui.pill></td>
                        <td><x-ui.pill :tone="in_array($suborder->status ?? '', ['delivered', 'completed'], true) ? 'on' : 'warn'">{{ str_replace('_', ' ', $suborder->status ?? 'unfulfilled') }}</x-ui.pill></td>
                        <td>{{ $qty }} {{ $qty === 1 ? 'item' : 'items' }}</td>
                        <td class="row-actions">
                            @if ($order->status === 'pending_payment')
                                <form method="post" action="{{ route('admin.orders.capture', $order) }}">@csrf<button class="btn btn-primary" type="submit">Mark paid</button></form>
                            @endif
                            @if ($suborder && $next)
                                <form method="post" action="{{ route('admin.suborders.fulfil', $suborder) }}">@csrf<button class="btn btn-secondary" type="submit">{{ str_replace('_', ' ', $next) }}</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                @if ($orders->count() === 0)
                    <tr><td colspan="9">No orders match this view.</td></tr>
                @endif
            @endif
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => ($pageKey === 'suborders' || $panel === 'vendor') ? $suborders : $orders])
@endsection
