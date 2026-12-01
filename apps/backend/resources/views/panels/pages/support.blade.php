@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Support',
        'tabs' => [
            ['label' => 'All', 'status' => ''],
            ['label' => 'Open', 'status' => 'open'],
            ['label' => 'Closed', 'status' => 'closed'],
        ],
    ])
    <x-ui.table>
        <thead><tr><th>Subject</th><th>From</th><th>Status</th><th></th></tr></thead>
        <tbody>
            @forelse ($tickets as $ticket)
                <tr>
                    <td><span class="order-id">{{ $ticket->subject }}</span></td>
                    <td>{{ $ticket->requester_email }}</td>
                    <td><span class="pill {{ $ticket->status === 'open' ? 'pill-pending' : '' }}">{{ $ticket->status }}</span></td>
                    <td>
                        @if ($ticket->status === 'open')
                            <form method="post" action="{{ route('admin.tickets.close', $ticket) }}">@csrf<button class="btn btn-secondary" type="submit">Close</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No tickets match this view.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $tickets])
@endsection
