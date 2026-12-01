@props(['title', 'count' => null, 'icon' => null])

<header class="page-header">
    <div class="list-title">
        @if ($icon)
            {!! \App\Panels\NavIcons::render($icon) !!}
        @endif
        <h1>{{ $title }}</h1>
        @if ($count !== null)
            <span class="count">{{ $count }}</span>
        @endif
    </div>
    <div class="page-actions">
        {{ $actions ?? '' }}
        {{ $slot }}
    </div>
</header>
