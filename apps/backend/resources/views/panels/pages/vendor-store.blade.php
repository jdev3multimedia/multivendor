@extends('panels.layout')

@section('content')
    <header class="page-header">
        <h1>{{ $currentVendor->name }}</h1>
    </header>
    <section class="card">
        <dl class="facts">
            <div><dt>Marketplace</dt><dd>{{ $currentTenant->name }}</dd></div>
            <div><dt>Slug</dt><dd>{{ $currentVendor->slug }}</dd></div>
            <div><dt>Status</dt><dd><span class="pill {{ $currentVendor->status === 'pending' ? 'pill-warn' : '' }}">{{ $currentVendor->status }}</span></dd></div>
        </dl>
    </section>
@endsection
