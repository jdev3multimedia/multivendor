@props(['id', 'title'])

<dialog id="{{ $id }}" class="modal" {{ $attributes }}>
    <form method="dialog"><x-ui.button type="submit">Close</x-ui.button></form>
    <h2>{{ $title }}</h2>
    {{ $slot }}
</dialog>
