@props(['variant' => 'secondary', 'href' => null, 'type' => 'button'])

@php
    $class = 'btn '.($variant === 'primary' ? 'btn-primary' : 'btn-secondary');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
