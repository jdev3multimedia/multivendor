@extends('panels.layout')

@section('content')
    <x-ui.page-header title="Product add-ons" icon="products" :count="$rows->total()">
        <x-slot:actions>
            <button class="btn btn-primary" type="button" onclick="document.getElementById('new-addon').showModal()">Add add-on</button>
        </x-slot:actions>
    </x-ui.page-header>
    @if ($errors->any())<p class="zone-note">{{ $errors->first() }}</p>@endif
    <section class="card module-list">
        <table class="module-table">
            <thead><tr><th>Product</th><th>Add-on</th><th>Price</th></tr></thead>
            <tbody>
                @forelse ($addons as $addon)
                    <tr>
                        <td>{{ $addon->product->name }}</td>
                        <td>{{ $addon->name }}</td>
                        <td>{{ \App\Support\Money::format((int) $addon->price_minor, $addon->currency_code) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">No add-ons yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    <dialog id="new-addon">
        <div class="dialog-head"><h2>Add add-on</h2><form method="dialog"><button class="btn btn-secondary" type="submit">Close</button></form></div>
        <form method="post" action="{{ route('admin.addons.store') }}">
            @csrf
            <label for="addon-product">Product</label>
            <select id="addon-product" name="product_id" required>
                @foreach ($productOptions as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach
            </select>
            <label for="addon-name">Name</label>
            <input id="addon-name" name="name" required maxlength="80">
            <label for="addon-price">Price</label>
            <input id="addon-price" name="price" required placeholder="1.00">
            <div class="dialog-actions"><button class="btn btn-primary" type="submit">Save</button></div>
        </form>
    </dialog>
@endsection
