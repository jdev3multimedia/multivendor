@php
    $count = isset($rows) && $rows instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $rows->total() : null;
@endphp
<x-ui.page-header :title="$listTitle" :count="$count" :icon="$pageKey ?? null">
    <x-slot:actions>
        @isset($secondary){!! $secondary !!}@endisset
        @isset($primary){!! $primary !!}@endisset
    </x-slot:actions>
</x-ui.page-header>
<section class="index">
    <x-ui.metrics :items="$metrics ?? []" />
    <div class="table-bar">
        <x-ui.tabs :tabs="$tabs ?? []" />
        <x-ui.search :hint="$searchHint ?? 'Search'" />
    </div>
