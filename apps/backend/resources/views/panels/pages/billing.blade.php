@extends('panels.layout')

@section('content')
    @php
        $settings = $subscriptionSettings;
        $payload = [
            'csrf' => csrf_token(),
            'saveUrl' => route('admin.subscription-settings.update'),
            'error' => $errors->first() ?: null,
            'trialLabel' => 'Enable free trial',
            'trialDays' => (int) old('trial_days', $settings->trial_days),
            'settings' => [
                'trial' => (bool) old('trial_enabled', $settings->trial_enabled),
                'trialDays' => (int) old('trial_days', $settings->trial_days),
                'reminders' => (bool) old('reminder_enabled', $settings->reminder_enabled),
                'remind7' => (bool) old('remind_7', $settings->remind_7),
                'remind3' => (bool) old('remind_3', $settings->remind_3),
                'remind1' => (bool) old('remind_1', $settings->remind_1),
                'autoRenew' => (bool) old('auto_renew', $settings->auto_renew),
                'renewalReminder' => (bool) old('renewal_reminder_enabled', $settings->renewal_reminder_enabled),
                'renewalDays' => (int) old('renewal_reminder_days', $settings->renewal_reminder_days),
                'cancellation' => (bool) old('cancellation_allowed', $settings->cancellation_allowed),
                'policy' => (string) old('cancellation_policy', $settings->cancellation_policy ?? ''),
                'grace' => (bool) old('grace_enabled', $settings->grace_enabled),
                'graceDays' => (int) old('grace_days', $settings->grace_days),
                'upgrade' => (bool) old('allow_upgrade', $settings->allow_upgrade),
                'downgrade' => (bool) old('allow_downgrade', $settings->allow_downgrade),
            ],
        ];
    @endphp
    <div id="package-settings-app"></div>
    <script type="application/json" id="package-settings-payload">@json($payload)</script>
@endsection
