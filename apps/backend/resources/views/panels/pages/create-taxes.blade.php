@extends('panels.layout')

@section('content')
    @php
        $setup = $taxSetup ?? new \App\Domain\Tax\Models\TaxSetup(['price_mode' => 'exclusive', 'apply_using' => 'category', 'custom_rate_kind' => 'percentage']);
        $currency = $taxCurrency ?? 'INR';
        $assigned = $setup->tenant_id
            ? \App\Domain\Tax\Models\ModuleTaxSetup::query()->where('tenant_id', $setup->tenant_id)->pluck('tax_template_id', 'business_module_id')
            : collect();
        $modules = \App\Domain\Modules\Models\BusinessModule::query()->orderBy('name')->get()->map(function ($module) use ($setup, $assigned) {
            $saved = $assigned[$module->id] ?? null;
            if ($saved === null && $setup->exists) {
                $saved = $module->type === 'parcel' || $module->key === 'parcel'
                    ? $setup->parcel_tax_template_id
                    : $setup->order_tax_template_id;
            }

            return [
                'id' => (string) $module->id,
                'name' => $module->name,
                'taxId' => (string) ($saved ?? ''),
            ];
        })->values();
        $payload = [
            'page' => request()->route('page') === 'setup-taxes' ? 'settings' : 'categories',
            'heading' => request()->route('page') === 'setup-taxes' ? 'Setup Tax Calculation' : 'Tax categories',
            'csrf' => csrf_token(),
            'emptyTitle' => 'No taxes yet',
            'addLabel' => 'Add category',
            'error' => $errors->any() ? $errors->first() : null,
            'canManage' => (bool) auth()->user()->is_platform_admin,
            'storeUrl' => route('admin.taxes.store'),
            'setupUrl' => route('admin.taxes.setup'),
            'currency' => $currency,
            'taxes' => collect($rows)->map(fn ($template) => [
                'id' => (string) $template->id,
                'name' => $template->name,
                'label' => $template->displayName(),
                'option' => $template->displayName().' ('.$template->rateLabel().')',
                'rate' => $template->rateLabel(),
                'kind' => ($template->rate_kind ?: 'percentage') === 'fixed' ? 'Fixed' : 'Percentage',
                'kindValue' => ($template->rate_kind ?: 'percentage') === 'fixed' ? 'fixed' : 'percentage',
                'value' => ($template->rate_kind ?: 'percentage') === 'fixed'
                    ? number_format(((int) $template->amount_minor) / 100, 2, '.', '')
                    : (string) $template->rate_percent,
                'active' => (bool) $template->is_active,
                'updateUrl' => route('admin.taxes.update', $template),
                'statusUrl' => route('admin.taxes.status', $template),
                'deleteUrl' => route('admin.taxes.destroy', $template),
            ])->values(),
            'settings' => [
                'vendor' => (bool) $setup->vendor_calculation_enabled,
                'priceMode' => $setup->price_mode ?: 'exclusive',
                'modules' => $modules,
            ],
        ];
    @endphp
    <div id="tax-app"></div>
    <script type="application/json" id="tax-payload">@json($payload)</script>
@endsection
