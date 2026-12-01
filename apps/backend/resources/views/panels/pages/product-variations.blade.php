@extends('panels.layout')

@section('content')
    <x-ui.page-header title="Product variations" icon="products" :count="$rows->total()">
        <x-slot:actions>
            <button class="btn btn-primary" type="button" onclick="document.getElementById('new-variation').showModal()">Add variation</button>
        </x-slot:actions>
    </x-ui.page-header>
    @if ($errors->any())<p class="zone-note">{{ $errors->first() }}</p>@endif
    <section class="card module-list">
        <table class="module-table">
            <thead><tr><th>Product</th><th>Variation</th><th>SKU</th><th>Price</th></tr></thead>
            <tbody>
                @forelse ($variations as $variation)
                    <tr>
                        <td>{{ $variation->product->name }}</td>
                        <td>{{ $variation->name }}</td>
                        <td>{{ $variation->sku }}</td>
                        <td>{{ \App\Support\Money::format((int) $variation->price_minor, $variation->currency_code) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No variations yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    <dialog id="new-variation">
        <div class="dialog-head"><h2>Add variation</h2><form method="dialog"><button class="btn btn-secondary" type="submit">Close</button></form></div>
        <form method="post" action="{{ route('admin.variations.store') }}">
            @csrf
            <label for="variation-product">Product</label>
            <select id="variation-product" name="product_id" required>
                @foreach ($productOptions as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach
            </select>
            <label for="variation-name">Name</label>
            <input id="variation-name" name="name" required maxlength="80">
            <label for="variation-sku">SKU</label>
            <input id="variation-sku" name="sku" required maxlength="40">
            <label for="variation-price">Price</label>
            <input id="variation-price" name="price" required placeholder="10.00">
            <div class="dialog-actions"><button class="btn btn-primary" type="submit">Save</button></div>
        </form>
    </dialog>
@endsection
