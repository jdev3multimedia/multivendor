@extends('panels.layout')

@section('content')
    @php $settings = $subscriptionSettings; @endphp
    <x-ui.page-header title="Subscription settings" icon="billing" />
    @if ($errors->any())<p class="zone-note">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route('admin.subscription-settings.update') }}" class="card">
        @csrf
        <input type="hidden" name="section" value="trial">
        <label class="module-toggle">Offer free trial
            <span class="zone-switch zone-row-switch">
                <input type="hidden" name="trial_enabled" value="0">
                <input type="checkbox" name="trial_enabled" value="1" @checked(old('trial_enabled', $settings->trial_enabled))>
            </span>
        </label>
        <p class="zone-section-note">Vendors can try a package before they pay.</p>
        <div class="zone-split">
            <label for="trial-days">Free trial period
                <input id="trial-days" name="trial_days" type="number" min="1" value="{{ old('trial_days', $settings->trial_days) }}" required>
            </label>
            <label>Unit
                <input value="Day" disabled>
            </label>
        </div>
        <div class="zone-actions"><button class="btn btn-primary" type="submit">Submit</button></div>
    </form>
    <form method="post" action="{{ route('admin.subscription-settings.update') }}" class="card zone-fields">
        @csrf
        <input type="hidden" name="section" value="warning">
        <h2>Show deadline warning</h2>
        <p class="zone-section-note">Days before expiry when the renewal message is shown.</p>
        <div class="zone-split">
            <label for="warning-days">Days
                <input id="warning-days" name="warning_days" type="number" min="1" value="{{ old('warning_days', $settings->warning_days) }}" required>
            </label>
            <label for="warning-message">Message
                <input id="warning-message" name="warning_message" maxlength="180" value="{{ old('warning_message', $settings->warning_message) }}" required>
            </label>
        </div>
        <div class="zone-actions"><button class="btn btn-primary" type="submit">Submit</button></div>
    </form>
    <form method="post" action="{{ route('admin.subscription-settings.update') }}" class="card zone-fields">
        @csrf
        <input type="hidden" name="section" value="return">
        <h2>Return money restriction</h2>
        <p class="zone-section-note">After this much of the package period is used, changing the package does not return the fee.</p>
        <label for="return-percent">Subscription usage time (%)
            <input id="return-percent" name="return_after_percent" type="number" min="0" max="100" value="{{ old('return_after_percent', $settings->return_after_percent) }}" required>
        </label>
        <div class="zone-actions"><button class="btn btn-primary" type="submit">Submit</button></div>
    </form>
@endsection
