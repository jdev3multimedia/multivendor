@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Branch stock',
        'primary' => '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'receive-stock\').showModal()">Receive stock</button>',
    ])
    <x-ui.table>
        <thead><tr><th>Product</th><th>Branch</th><th>On hand</th><th>Reserved</th><th>Available</th></tr></thead>
        <tbody>
            @forelse ($stock as $row)
                <tr>
                    <td><span class="order-id">{{ $row->product->name }}</span></td>
                    <td>{{ $row->branch->name }}</td>
                    <td>{{ $row->on_hand }}</td>
                    <td>{{ $row->reserved }}</td>
                    <td>{{ $row->on_hand - $row->reserved - $row->safety_stock }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No stock matches this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $stock])
    <dialog id="receive-stock">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Receive stock</h2>
        <form method="post" action="{{ $panel === 'vendor' ? route('vendor.stock.receive') : route('admin.stock.receive') }}">
            @csrf
            <label for="stock-branch">Branch</label>
            <select id="stock-branch" name="branch_id" required>
                @foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach
            </select>
            <label for="stock-product">Product</label>
            <select id="stock-product" name="product_id" required>
                @foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach
            </select>
            <label for="stock-qty">Quantity received</label>
            <input id="stock-qty" name="qty" type="number" min="1" value="1" required>
            <button class="btn btn-primary" type="submit">Receive</button>
        </form>
    </dialog>
@endsection
