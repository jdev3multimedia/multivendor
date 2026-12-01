@extends('panels.layout')

@section('content')
    <x-ui.page-header title="Withdrawals" icon="ledger" :count="$rows->total()">
        <x-slot:actions>
            <button class="btn btn-primary" type="button" onclick="document.getElementById('new-withdrawal').showModal()">Add withdrawal</button>
        </x-slot:actions>
    </x-ui.page-header>
    @if ($errors->any())<p class="zone-note">{{ $errors->first() }}</p>@endif
    <section class="card module-list">
        <table class="module-table">
            <thead><tr><th>Store</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($withdrawals as $withdrawal)
                    <tr>
                        <td>{{ $withdrawal->vendor->name }}</td>
                        <td>{{ \App\Support\Money::format((int) $withdrawal->amount_minor, $withdrawal->currency_code) }}</td>
                        <td>{{ $withdrawal->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">No withdrawals yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    <dialog id="new-withdrawal">
        <div class="dialog-head"><h2>Add withdrawal</h2><form method="dialog"><button class="btn btn-secondary" type="submit">Close</button></form></div>
        <form method="post" action="{{ route('admin.withdrawals.store') }}">
            @csrf
            <label for="withdrawal-store">Store</label>
            <select id="withdrawal-store" name="vendor_id" required>
                @foreach ($storeOptions as $store)<option value="{{ $store->id }}">{{ $store->name }}</option>@endforeach
            </select>
            <label for="withdrawal-amount">Amount</label>
            <input id="withdrawal-amount" name="amount" required placeholder="100.00">
            <div class="dialog-actions"><button class="btn btn-primary" type="submit">Save</button></div>
        </form>
    </dialog>
@endsection
