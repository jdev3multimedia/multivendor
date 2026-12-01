@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Coupons',
        'primary' => '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-coupon\').showModal()">Add coupon</button>',
        'tabs' => [
            ['label' => 'All', 'status' => ''],
            ['label' => 'Vendor funded', 'status' => 'vendor'],
            ['label' => 'Platform funded', 'status' => 'platform'],
        ],
    ])
    <x-ui.table>
        <thead><tr><th>Code</th><th>Percent</th><th>Funding</th></tr></thead>
        <tbody>
            @forelse ($coupons as $coupon)
                <tr>
                    <td><span class="order-id">{{ $coupon->code }}</span></td>
                    <td>{{ $coupon->value }}</td>
                    <td><span class="pill {{ $coupon->funding === 'platform' ? 'pill-pending' : '' }}">{{ $coupon->funding }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3">No coupons match this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $coupons])
    <dialog id="new-coupon">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Add coupon</h2>
        <form method="post" action="{{ route('admin.coupons.store') }}">
            @csrf
            <label for="coupon-code">Code</label>
            <input id="coupon-code" name="code" required>
            <label for="coupon-value">Percent</label>
            <input id="coupon-value" name="value" type="number" min="1" max="100" required>
            <label for="coupon-funding">Funding</label>
            <select id="coupon-funding" name="funding"><option value="vendor">Vendor</option><option value="platform">Platform</option></select>
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
    </dialog>
@endsection
