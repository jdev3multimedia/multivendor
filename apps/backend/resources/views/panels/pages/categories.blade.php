@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Categories',
        'rows' => $rows,
        'primary' => '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-category\').showModal()">Add category</button>',
    ])
    <x-ui.table>
        <thead><tr><th>Name</th><th>Slug</th></tr></thead>
        <tbody>
            @forelse ($rows as $category)
                <tr>
                    <td><span class="order-id">{{ $category->name }}</span></td>
                    <td>{{ $category->slug }}</td>
                </tr>
            @empty
                <tr><td colspan="2">No categories yet. Vendors cannot create these.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $rows])
    <dialog id="new-category">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Add category</h2>
        <form method="post" action="{{ route('admin.categories.store') }}">
            @csrf
            <label for="category-name">Name</label>
            <input id="category-name" name="name" required>
            <label for="parent">Parent</label>
            <select id="parent" name="parent_id">
                <option value="">None</option>
                @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
            </select>
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
    </dialog>
@endsection
