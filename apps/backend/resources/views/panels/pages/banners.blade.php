@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Banners',
        'rows' => $banners,
        'primary' => '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-banner\').showModal()">Add banner</button>',
    ])
    @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
    <x-ui.table>
        <thead><tr><th>Title</th><th>Link</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($banners as $banner)
                <tr>
                    <td><span class="order-id">{{ $banner->title }}</span></td>
                    <td>{{ $banner->link ?: '—' }}</td>
                    <td><span class="pill {{ $banner->is_active ? '' : 'pill-pending' }}">{{ $banner->is_active ? 'active' : 'inactive' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3">No banners yet.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $banners])
    <dialog id="new-banner">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Add banner</h2>
        <form method="post" action="{{ route('admin.banners.store') }}">
            @csrf
            <label for="banner-title">Title</label>
            <input id="banner-title" name="title" value="{{ old('title') }}" required>
            <label for="banner-link">Link</label>
            <input id="banner-link" name="link" value="{{ old('link') }}">
            <label class="choice"><input type="checkbox" name="is_active" value="1" checked> Active</label>
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
    </dialog>
@endsection
