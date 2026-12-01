@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Audit log',
    ])
    <x-ui.table>
        <thead><tr><th>When</th><th>Action</th><th>Actor</th><th>Entity</th></tr></thead>
        <tbody>
            @forelse ($events as $event)
                <tr>
                    <td>{{ $event->created_at?->format('M j, g:i a') }}</td>
                    <td><span class="order-id">{{ $event->action }}</span></td>
                    <td>{{ $event->actor->email ?? '—' }}</td>
                    <td>{{ $event->entity_type }} {{ $event->entity_id }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No events match this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $events])
@endsection
