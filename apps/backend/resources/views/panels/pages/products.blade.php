@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Products',
        'rows' => $products,
        'primary' => '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-product\').showModal()">Add product</button>',
        'tabs' => [
            ['label' => 'All', 'status' => ''],
            ['label' => 'Pending', 'status' => 'pending'],
            ['label' => 'Published', 'status' => 'published'],
        ],
    ])
    <x-ui.table>
        <thead><tr><th>Product</th><th>SKU</th><th>Store</th><th>Price</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <td><span class="order-id">{{ $product->name }}</span></td>
                    <td>{{ $product->sku }}</td>
                    <td>{{ $product->vendor->name }}</td>
                    <td>{{ \App\Support\Money::format($product->price_minor, $product->currency_code) }}</td>
                    <td><x-ui.pill :tone="$product->status === 'pending' ? 'pending' : 'on'">{{ $product->status }}</x-ui.pill></td>
                </tr>
            @empty
                <tr><td colspan="5">No products match this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $products])
    <dialog id="new-product">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Add product</h2>
        <form method="post" action="{{ $panel === 'vendor' ? route('vendor.products.store') : route('admin.products.store') }}">
            @csrf
            @if ($panel === 'admin')
                <label for="vendor">Store</label>
                <select id="vendor" name="vendor_id" required>
                    @foreach ($storeOptions as $store)<option value="{{ $store->id }}">{{ $store->name }}</option>@endforeach
                </select>
            @endif
            <label for="product-name">Name</label>
            <input id="product-name" name="name" value="{{ old('name') }}" required>
            <label for="sku">SKU</label>
            <input id="sku" name="sku" value="{{ old('sku') }}" required>
            <label for="type">Type</label>
            <select id="type" name="type">
                @foreach (\App\Domain\Products\Models\Product::TYPES as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach
            </select>
            <label for="category">Category</label>
            <select id="category" name="category_id" required>
                @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
            </select>
            <label for="price">Price (INR)</label>
            <input id="price" name="price" value="{{ old('price', '0.00') }}" required>
            <label for="branch">Branch price</label>
            <select id="branch" name="branch_id">
                <option value="">Catalogue price only</option>
                @foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach
            </select>
            @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
            <button class="btn btn-primary" type="submit">Save as pending</button>
        </form>
    </dialog>
@endsection
