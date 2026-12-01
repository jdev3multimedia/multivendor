@props([
    'title',
    'rows' => null,
    'metrics' => [],
    'tabs' => [],
    'hint' => 'Search',
    'primary' => null,
    'secondary' => null,
])

@php
    $count = $rows instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $rows->total() : null;
@endphp

<x-ui.page-header :title="$title" :count="$count" :icon="$pageKey ?? null">
    <x-slot:actions>
        @isset($secondary){!! $secondary !!}@endisset
        @isset($primary){!! $primary !!}@endisset
        {{ $actions ?? '' }}
    </x-slot:actions>
</x-ui.page-header>
<section class="index">
    <x-ui.metrics :items="$metrics" />
    <x-ui.tabs :tabs="$tabs" />
    <x-ui.search :hint="$hint" />
    {{ $slot }}
    <x-ui.pager :rows="$rows" />
</section>
