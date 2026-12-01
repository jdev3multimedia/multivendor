@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Users and roles',
    ])
    <x-ui.table>
        <thead><tr><th>Name</th><th>Email</th><th>Role</th></tr></thead>
        <tbody>
            @forelse ($memberships as $membership)
                <tr>
                    <td><span class="order-id">{{ $membership->user->name }}</span></td>
                    <td>{{ $membership->user->email }}</td>
                    <td><span class="pill">{{ $membership->role }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3">No users match this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $memberships])
@endsection
