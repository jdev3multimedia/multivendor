<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tenant->name }}</title>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
</head>
<body>
<main class="main">
    <header class="page-header"><h1>{{ $tenant->name }}</h1></header>
    @if (session('order_number'))<p class="card">Order {{ session('order_number') }} is placed. Payment is cash on delivery until it is marked paid.</p>@endif
    @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
    <section class="card">
        <h2>Order</h2>
        <form method="post" action="{{ route('shop.checkout', $tenant->slug) }}">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <label>Product</label>
            <select name="product_id" required>
                @foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }} — {{ \App\Support\Money::format($product->price_minor, $product->currency_code) }}</option>@endforeach
            </select>
            <label>Branch</label>
            <select name="branch_id" required>
                @foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach
            </select>
            <label>Quantity</label><input name="qty" type="number" min="1" value="1" required>
            <label>Name</label><input name="customer_name" required>
            <label>Email</label><input name="customer_email" type="email" required>
            <label>Coupon</label><input name="coupon_code">
            <button class="btn btn-primary" type="submit">Place cash on delivery order</button>
        </form>
    </section>
    <section class="card">
        <h2>Support</h2>
        <form method="post" action="{{ route('shop.ticket', $tenant->slug) }}">
            @csrf
            <label>Email</label><input name="requester_email" type="email" required>
            <label>Subject</label><input name="subject" required>
            <label>Message</label><input name="body" required>
            <button class="btn btn-secondary" type="submit">Send</button>
        </form>
    </section>
</main>
</body>
</html>
