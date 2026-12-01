@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Stores',
        'rows' => $vendors,
        'primary' => '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-store\').showModal()">Add store</button>',
        'tabs' => [
            ['label' => 'All', 'status' => ''],
            ['label' => 'Pending', 'status' => 'pending'],
            ['label' => 'Active', 'status' => 'active'],
            ['label' => 'Suspended', 'status' => 'suspended'],
        ],
    ])
    <x-ui.table>
        <thead><tr><th>Store</th><th>Slug</th><th>Zones</th><th>Orders</th><th>Status</th><th></th></tr></thead>
        <tbody>
            @forelse ($vendors as $vendor)
                <tr>
                    <td><span class="order-id">{{ $vendor->name }}</span></td>
                    <td>{{ $vendor->slug }}</td>
                    <td>{{ $vendor->zones->pluck('name')->join(', ') ?: '—' }}</td>
                    <td>{{ $vendor->suborders_count }}</td>
                    <td><span class="pill {{ $vendor->status === 'pending' ? 'pill-pending' : ($vendor->status === 'suspended' ? 'pill-warn' : '') }}">{{ $vendor->status }}</span></td>
                    <td>
                        <button class="btn btn-secondary" type="button" data-zone-url="{{ route('admin.stores.zones', $vendor) }}" data-zones="{{ $vendor->zones->pluck('id')->join(',') }}">Zones</button>
                        <form method="post" action="{{ route('admin.stores.status', $vendor) }}">
                            @csrf
                            <input type="hidden" name="status" value="{{ $vendor->status === 'active' ? 'suspended' : 'active' }}">
                            <button class="btn btn-secondary" type="submit">{{ $vendor->status === 'active' ? 'Suspend' : 'Approve' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No stores match this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $vendors])
    <dialog id="store-zones">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Zones this store uses</h2>
        <form method="post" id="store-zones-form">
            @csrf
            <div class="zone-picks">
                @forelse ($zoneChoices as $zone)
                    <label><input type="checkbox" name="zone_ids[]" value="{{ $zone->id }}"> {{ $zone->name }}</label>
                @empty
                    <p>No zones yet. Add a zone first.</p>
                @endforelse
            </div>
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
    </dialog>
    <dialog id="new-store">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Add store</h2>
        <form method="post" action="{{ route('admin.stores.store') }}">
            @csrf
            <label for="store-name">Name</label>
            <input id="store-name" name="name" value="{{ old('name') }}" required>
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
    </dialog>
    <script>
        (function () {
            var form = document.getElementById('store-zones-form')
            var dialog = document.getElementById('store-zones')
            document.querySelectorAll('[data-zone-url]').forEach(function (button) {
                button.addEventListener('click', function () {
                    form.action = button.getAttribute('data-zone-url')
                    var selected = (button.getAttribute('data-zones') || '').split(',').filter(Boolean)
                    form.querySelectorAll('input[name="zone_ids[]"]').forEach(function (input) {
                        input.checked = selected.indexOf(input.value) !== -1
                    })
                    dialog.showModal()
                })
            })
        })()
    </script>
@endsection
