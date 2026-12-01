@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Branches',
        'primary' => '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-branch\').showModal()">Add branch</button>',
    ])
    <x-ui.table>
        <thead><tr><th>Name</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($rows as $branch)
                <tr>
                    <td><span class="order-id">{{ $branch->name }}</span></td>
                    <td><span class="pill">{{ $branch->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="2">No branches match this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $rows])
    <dialog id="new-branch">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Add branch</h2>
        <form method="post" action="{{ $panel === 'vendor' ? route('vendor.branches.store') : route('admin.branches.store') }}">
            @csrf
            @if ($panel === 'admin')
                <label for="store">Store</label>
                <select id="store" name="vendor_id" required>
                    @foreach ($storeOptions as $store)
                        <option value="{{ $store->id }}">{{ $store->name }}</option>
                    @endforeach
                </select>
            @endif
            <label for="branch-name">Branch name</label>
            <input id="branch-name" name="name" required>
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
    </dialog>
@endsection
