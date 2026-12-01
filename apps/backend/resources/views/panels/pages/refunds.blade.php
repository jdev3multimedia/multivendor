@extends('panels.layout')

@section('content')
    <x-ui.page-header title="Order refunds" icon="refunds" :count="$rows->total()">
        <x-slot:actions>
            <button class="btn btn-primary" type="button" onclick="document.getElementById('new-refund').showModal()">Add refund</button>
        </x-slot:actions>
    </x-ui.page-header>
    @if ($errors->any())<p class="zone-note">{{ $errors->first() }}</p>@endif
    <section class="card module-list">
        <table class="module-table">
            <thead><tr><th>Order</th><th>Amount</th><th>Reason</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($refunds as $refund)
                    <tr>
                        <td>{{ $refund->order->number }}</td>
                        <td>{{ \App\Support\Money::format((int) $refund->amount_minor, $refund->currency_code) }}</td>
                        <td>{{ $refund->reason }}</td>
                        <td>{{ $refund->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No refunds yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    <dialog id="new-refund">
        <div class="dialog-head"><h2>Add refund</h2><form method="dialog"><button class="btn btn-secondary" type="submit">Close</button></form></div>
        <form method="post" action="{{ route('admin.refunds.store') }}">
            @csrf
            <label for="refund-order">Order</label>
            <select id="refund-order" name="order_id" required>
                @foreach ($orderOptions as $order)<option value="{{ $order->id }}">{{ $order->number }}</option>@endforeach
            </select>
            <label for="refund-amount">Amount</label>
            <input id="refund-amount" name="amount" required placeholder="10.00">
            <label for="refund-reason">Reason</label>
            <input id="refund-reason" name="reason" required maxlength="180">
            <div class="dialog-actions"><button class="btn btn-primary" type="submit">Save</button></div>
        </form>
    </dialog>
@endsection
