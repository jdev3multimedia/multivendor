@extends('panels.layout')

@section('content')
    @php $primary = '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-tenant\').showModal()">Add marketplace</button>'; @endphp
    @include('panels.partials.index-open', ['listTitle' => 'Marketplaces', 'rows' => $rows ?? $tenants, 'primary' => $primary])
    <x-ui.table>
        <thead><tr><th>Name</th><th>Slug</th><th>Status</th><th>Stores</th></tr></thead>
        <tbody>
            @forelse ($tenants as $tenant)
                <tr>
                    <td><span class="order-id">{{ $tenant->name }}</span></td>
                    <td>{{ $tenant->slug }}</td>
                    <td><span class="pill">{{ $tenant->status }}</span></td>
                    <td>{{ $tenant->vendors_count }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No marketplaces yet.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $tenants])
    <dialog id="new-tenant">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Add marketplace</h2>
        <form method="post" action="{{ route('admin.tenants.store') }}">
            @csrf
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name') }}" required>
            <label for="slug">Slug</label>
            <input id="slug" name="slug" value="{{ old('slug') }}" required>
            <label for="host">Host</label>
            <input id="host" name="host" value="{{ old('host') }}" required>
            @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
    </dialog>
@endsection
