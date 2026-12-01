@extends('panels.layout')

@section('content')
    @php
        $section = $settingsSection ?? 'business';
        $saved = $businessSettings ?? [];
        $profile = $businessProfile ?? [];
        $currency = $currentTenant?->currency_code ?? 'INR';
        $tabs = [
            ['key' => 'business', 'label' => 'Business Info'],
            ['key' => 'payment', 'label' => 'Payment'],
            ['key' => 'vendor', 'label' => 'Vendor'],
            ['key' => 'order', 'label' => 'Order'],
            ['key' => 'refund', 'label' => 'Refund'],
            ['key' => 'deliveryman', 'label' => 'Deliveryman'],
            ['key' => 'customer', 'label' => 'Customer'],
            ['key' => 'priority', 'label' => 'Priority Setup'],
            ['key' => 'disbursement', 'label' => 'Disbursement'],
            ['key' => 'messages', 'label' => 'Automated Message'],
        ];
        $payload = [
            'action' => route('admin.settings.update'),
            'csrf' => csrf_token(),
            'section' => $section,
            'currency' => $currency,
            'available' => $currentTenant !== null,
            'error' => $errors->any() ? $errors->first() : null,
            'tabs' => array_map(fn ($tab) => $tab + ['href' => route('admin.page', ['page' => 'settings', 'section' => $tab['key']])], $tabs),
            'labels' => ['Basic information', 'Cash on delivery', 'Offline payment'],
            'tenant' => [
                'name' => $currentTenant?->name ?? '',
                'contact_email' => $currentTenant?->contact_email ?? '',
                'phone' => $currentTenant?->phone ?? '',
                'country' => $currentTenant?->country ?? '',
                'address' => $currentTenant?->address ?? '',
                'timezone' => $currentTenant?->timezone ?? 'Asia/Kolkata',
                'currency_code' => $currency,
                'maintenance' => (bool) ($currentTenant?->maintenance),
            ],
            'profile' => $profile,
            'saved' => $saved,
            'old' => old() ?: [],
            'logo' => $currentTenant?->logo_path ? asset('storage/'.$currentTenant->logo_path) : null,
            'favicon' => $currentTenant?->favicon_path ? asset('storage/'.$currentTenant->favicon_path) : null,
            'modules' => ($settingModules ?? collect())->map(fn ($module) => ['id' => $module->id, 'name' => $module->name])->values(),
            'reasons' => $saved['reasons'] ?? [],
        ];
    @endphp
    <div id="settings-app"></div>
    <script type="application/json" id="settings-payload">@json($payload)</script>
@endsection
