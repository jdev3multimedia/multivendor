@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Customers',
        'rows' => $customers,
        'searchHint' => 'Search is not used on this list',
    ])
    <x-ui.table>
        <thead><tr><th>Customer</th><th>Email</th><th>Orders</th></tr></thead>
        <tbody>
            @forelse ($customers as $customer)
                <tr>
                    <td><span class="order-id">{{ $customer->customer_name }}</span></td>
                    <td>{{ $customer->customer_email }}</td>
                    <td>{{ $customer->orders_count }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No customers have placed an order yet.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $customers])
@endsection
