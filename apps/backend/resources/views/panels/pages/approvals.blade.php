@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Approval queue',
    ])
    <x-ui.table>
        <thead><tr><th>Product</th><th>SKU</th><th>Store</th><th></th></tr></thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <td><span class="order-id">{{ $product->name }}</span></td>
                    <td>{{ $product->sku }}</td>
                    <td>{{ $product->vendor->name }}</td>
                    <td>
                        <form method="post" action="{{ route('admin.products.approve', $product) }}">
                            @csrf
                            <button class="btn btn-primary" type="submit">Publish</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Nothing waiting for approval.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $products])
@endsection
