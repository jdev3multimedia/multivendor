@props(['tone' => 'default'])

@php
    $tones = [
        'pending' => 'pill-pending',
        'warn' => 'pill-warn',
        'on' => 'pill-on',
        'off' => 'pill-off',
    ];
@endphp

<span {{ $attributes->merge(['class' => trim('pill '.($tones[$tone] ?? ''))]) }}>{{ $slot }}</span>
