@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Staff',
        'primary' => '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-staff\').showModal()">Add staff</button>',
    ])
    <x-ui.table>
        <thead><tr><th>Name</th><th>Email</th></tr></thead>
        <tbody>
            @forelse ($memberships as $membership)
                <tr>
                    <td><span class="order-id">{{ $membership->user->name }}</span></td>
                    <td>{{ $membership->user->email }}</td>
                </tr>
            @empty
                <tr><td colspan="2">No store staff match this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $memberships])
    <dialog id="new-staff">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Add staff</h2>
        <form method="post" action="{{ $panel === 'vendor' ? route('vendor.staff.store') : route('admin.staff.store') }}">
            @csrf
            @if ($panel === 'admin')
                <label for="staff-store">Store</label>
                <select id="staff-store" name="vendor_id" required>
                    @foreach ($storeOptions as $store)
                        <option value="{{ $store->id }}">{{ $store->name }}</option>
                    @endforeach
                </select>
            @endif
            <label for="staff-name">Name</label>
            <input id="staff-name" name="name" required>
            <label for="staff-email">Email</label>
            <input id="staff-email" name="email" type="email" required>
            <label for="staff-password">Password</label>
            <input id="staff-password" name="password" type="password" required>
            @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
    </dialog>
@endsection
