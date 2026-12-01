@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => ($pageKey === 'riders' || $panel === 'vendor') ? 'Riders' : 'Dispatch',
        'primary' => '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-rider\').showModal()">Add rider</button>',
        'secondary' => $panel === 'admin' ? '<button class="btn btn-secondary" type="button" onclick="document.getElementById(\'new-offer\').showModal()">Offer delivery</button>' : null,
    ])
    <x-ui.table>
        <thead><tr><th>Rider</th><th>Phone</th></tr></thead>
        <tbody>
            @forelse ($riders as $rider)
                <tr>
                    <td><span class="order-id">{{ $rider->name }}</span></td>
                    <td>{{ $rider->phone }}</td>
                </tr>
            @empty
                <tr><td colspan="2">No riders match this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $riders])
    <dialog id="new-rider">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Add rider</h2>
        <form method="post" action="{{ $panel === 'vendor' ? route('vendor.riders.store') : route('admin.riders.store') }}">
            @csrf
            <label for="rider-name">Rider name</label>
            <input id="rider-name" name="name" required>
            <label for="rider-phone">Phone</label>
            <input id="rider-phone" name="phone" required>
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
    </dialog>
    @if ($panel === 'admin')
        <dialog id="new-offer">
            <form method="dialog"><button type="submit">Close</button></form>
            <h2>Offer delivery</h2>
            <form method="post" action="{{ route('admin.assignments.store') }}">
                @csrf
                <label for="offer-suborder">Suborder</label>
                <select id="offer-suborder" name="order_suborder_id">
                    @foreach ($suborders as $suborder)<option value="{{ $suborder->id }}">#{{ $suborder->id }}</option>@endforeach
                </select>
                <label for="offer-rider">Rider</label>
                <select id="offer-rider" name="rider_id">
                    @foreach ($riderOptions as $rider)<option value="{{ $rider->id }}">{{ $rider->name }}</option>@endforeach
                </select>
                <button class="btn btn-primary" type="submit">Offer</button>
            </form>
        </dialog>
    @endif
@endsection
