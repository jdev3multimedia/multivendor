@props(['tabs' => []])

@if (!empty($tabs))
    <nav class="tabs" aria-label="Views">
        @foreach ($tabs as $tab)
            <a class="tab {{ (string) request('status', '') === (string) ($tab['status'] ?? '') ? 'is-active' : '' }}" href="{{ request()->fullUrlWithQuery(['status' => ($tab['status'] ?? '') !== '' ? $tab['status'] : null, 'page' => null]) }}">{{ $tab['label'] }}</a>
        @endforeach
    </nav>
@endif
