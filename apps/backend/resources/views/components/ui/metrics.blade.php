@props(['items' => []])

@if (!empty($items))
    <div class="metric-strip">
        @foreach ($items as $metric)
            <article class="metric">
                <p class="metric-label">{{ $metric['label'] }}</p>
                <p class="metric-value">{{ $metric['value'] }}</p>
            </article>
        @endforeach
    </div>
@endif
