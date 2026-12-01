@extends('panels.layout')

@section('content')
    <x-ui.page-header :title="$title" :icon="$pageKey ?? null" />
    <section class="card">
        <div class="zone-blank zone-blank-compact">
            @if (($pageKey ?? '') === 'clean-database')
                <h2>Clean database</h2>
                <p>This screen confirms a database cleanup. It does not delete records.</p>
            @else
                <h2>Nothing here yet</h2>
                <p>{{ $title }} will show up here when there is something to manage.</p>
            @endif
        </div>
    </section>
@endsection
