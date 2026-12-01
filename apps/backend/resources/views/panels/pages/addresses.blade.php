@extends('panels.layout')

@section('content')
    <x-ui.page-header title="Addresses" icon="zones" :count="$rows->total()">
        <x-slot:actions>
            <button class="btn btn-primary" type="button" onclick="document.getElementById('new-address').showModal()">Add address</button>
        </x-slot:actions>
    </x-ui.page-header>
    @if ($errors->any())<p class="zone-note">{{ $errors->first() }}</p>@endif
    <section class="card module-list">
        <table class="module-table">
            <thead><tr><th>Label</th><th>Address</th><th>City</th></tr></thead>
            <tbody>
                @forelse ($addresses as $address)
                    <tr>
                        <td>{{ $address->label }}</td>
                        <td>{{ $address->line }}</td>
                        <td>{{ $address->city }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">No addresses yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    <dialog id="new-address">
        <div class="dialog-head"><h2>Add address</h2><form method="dialog"><button class="btn btn-secondary" type="submit">Close</button></form></div>
        <form method="post" action="{{ route('admin.addresses.store') }}">
            @csrf
            <label for="address-label">Label</label>
            <input id="address-label" name="label" required maxlength="40" placeholder="Home">
            <label for="address-line">Address</label>
            <input id="address-line" name="line" required maxlength="160">
            <label for="address-city">City</label>
            <input id="address-city" name="city" required maxlength="80">
            <div class="dialog-actions"><button class="btn btn-primary" type="submit">Save</button></div>
        </form>
    </dialog>
@endsection
