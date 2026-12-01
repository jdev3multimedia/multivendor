@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Campaigns',
        'rows' => $campaigns,
        'primary' => '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-campaign\').showModal()">Add campaign</button>',
    ])
    @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
    <x-ui.table>
        <thead><tr><th>Name</th><th>Budget</th><th>Window</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($campaigns as $campaign)
                <tr>
                    <td><span class="order-id">{{ $campaign->name }}</span></td>
                    <td>{{ \App\Support\Money::format($campaign->budget_minor, $campaign->currency_code) }}</td>
                    <td>{{ $campaign->starts_at?->format('M j') ?? '—' }} – {{ $campaign->ends_at?->format('M j') ?? '—' }}</td>
                    <td>
                        <form method="post" action="{{ route('admin.campaigns.status', $campaign) }}">
                            @csrf
                            <select name="status" onchange="this.form.submit()">
                                @foreach (['draft', 'active', 'ended'] as $status)
                                    <option value="{{ $status }}" @selected($campaign->status === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No campaigns yet.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $campaigns])
    <dialog id="new-campaign">
        <form method="dialog"><button type="submit">Close</button></form>
        <h2>Add campaign</h2>
        <form method="post" action="{{ route('admin.campaigns.store') }}">
            @csrf
            <label for="campaign-name">Name</label>
            <input id="campaign-name" name="name" value="{{ old('name') }}" required>
            <label for="campaign-budget">Budget</label>
            <input id="campaign-budget" name="budget" value="{{ old('budget', '0.00') }}" required>
            <label for="campaign-currency">Currency</label>
            <select id="campaign-currency" name="currency_code" required>
                @foreach ($currencies as $currency)
                    <option value="{{ $currency->code }}">{{ $currency->code }}</option>
                @endforeach
            </select>
            <label for="campaign-start">Starts</label>
            <input id="campaign-start" type="date" name="starts_at" value="{{ old('starts_at') }}">
            <label for="campaign-end">Ends</label>
            <input id="campaign-end" type="date" name="ends_at" value="{{ old('ends_at') }}">
            <button class="btn btn-primary" type="submit">Save draft</button>
        </form>
    </dialog>
@endsection
