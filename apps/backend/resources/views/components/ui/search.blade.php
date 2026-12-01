@props(['hint' => 'Search'])

<form class="toolbar" method="get" action="{{ url()->current() }}">
    @if (request('status'))
        <input type="hidden" name="status" value="{{ request('status') }}">
    @endif
    @if (request('per_page'))
        <input type="hidden" name="per_page" value="{{ request('per_page') }}">
    @endif
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $hint }}" aria-label="Search this list">
    <x-ui.button type="submit">Search</x-ui.button>
</form>
