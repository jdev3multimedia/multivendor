<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLog;
use App\Domain\Modules\Models\BusinessModule;
use App\Domain\Settings\Models\Setting;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Money;
use App\Domain\Tenants\Models\TenantDomain;
use App\Domain\Stores\Models\Vendor;
use App\Domain\Tenants\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketplaceController extends Controller
{
    public function storeTenant(Request $request): RedirectResponse
    {
        if (! $request->user()->is_platform_admin) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:tenants,slug'],
            'host' => ['required', 'string', 'max:190', 'regex:/^[a-z0-9.-]+$/', 'unique:tenant_domains,host'],
        ]);

        $tenant = Tenant::query()->create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'status' => 'active',
        ]);
        TenantDomain::query()->create([
            'tenant_id' => $tenant->id,
            'host' => strtolower($data['host']),
            'type' => 'subdomain',
            'status' => 'active',
        ]);
        AuditLog::record($request, 'tenant.created', 'tenant', $tenant->id, $tenant->id);

        return redirect()->route('admin.page', 'tenants');
    }

    public function updateBusiness(Request $request): RedirectResponse
    {
        $tenant = $request->attributes->get('panel_tenant') ?? ($request->user()?->is_platform_admin ? Tenant::defaultForAdmin() : null);
        if ($tenant === null) {
            abort(403);
        }

        $section = (string) $request->input('section', 'business');
        if ($section !== 'business') {
            return $this->updateBusinessSection($request, $tenant, $section);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['required', 'string', 'max:80'],
            'currency_code' => ['required', 'string', 'size:3'],
            'maintenance' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:1024'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'time_format' => ['required', 'in:12,24'],
            'symbol_position' => ['required', 'in:before,after'],
            'decimal_places' => ['required', 'integer', 'between:0,4'],
            'business_model' => ['required', 'in:commission,subscription'],
            'commission_percent' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/', 'numeric', 'max:100'],
            'delivery_commission_percent' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/', 'numeric', 'max:100'],
            'additional_charge_name' => ['nullable', 'string', 'max:80'],
            'additional_charge_type' => ['required', 'in:fixed,percent'],
            'additional_charge_amount' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/', 'numeric', 'max:100000'],
        ]);

        $tenant->fill([
            'name' => $data['name'],
            'contact_email' => $data['contact_email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'country' => $data['country'] ?? null,
            'address' => $data['address'] ?? null,
            'timezone' => $data['timezone'],
            'currency_code' => strtoupper($data['currency_code']),
            'maintenance' => $request->boolean('maintenance'),
        ]);
        if ($request->hasFile('logo')) {
            $tenant->logo_path = $request->file('logo')->store("tenants/{$tenant->id}", 'public');
        }
        if ($request->hasFile('favicon')) {
            $tenant->favicon_path = $request->file('favicon')->store("tenants/{$tenant->id}", 'public');
        }
        $tenant->save();
        $chargeType = $data['additional_charge_type'];
        $chargeAmount = $data['additional_charge_amount'] ?? '';
        Setting::query()->updateOrCreate(
            ['scope_type' => 'tenant', 'scope_id' => $tenant->id, 'key' => 'business.profile'],
            ['value' => [
                'latitude' => ($data['latitude'] ?? '') === '' ? null : (string) $data['latitude'],
                'longitude' => ($data['longitude'] ?? '') === '' ? null : (string) $data['longitude'],
                'time_format' => $data['time_format'],
                'symbol_position' => $data['symbol_position'],
                'decimal_places' => (int) $data['decimal_places'],
                'business_model' => $data['business_model'],
                'commission_percent' => $this->percentHundredths($data['commission_percent'] ?? null),
                'delivery_commission_percent' => $this->percentHundredths($data['delivery_commission_percent'] ?? null),
                'commission_on_delivery' => $request->boolean('commission_on_delivery'),
                'additional_charge_name' => $data['additional_charge_name'] ?? '',
                'additional_charge_type' => $chargeType,
                'additional_charge_minor' => $chargeType === 'fixed' && $chargeAmount !== '' ? Money::toMinor((string) $chargeAmount) : null,
                'additional_charge_percent' => $chargeType === 'percent' ? $this->percentHundredths($chargeAmount === '' ? null : (string) $chargeAmount) : 0,
            ]],
        );
        AuditLog::record($request, 'tenant.business_updated', 'tenant', $tenant->id, $tenant->id);

        return redirect()->route('admin.page', ['page' => 'settings', 'section' => 'business']);
    }

    private function updateBusinessSection(Request $request, Tenant $tenant, string $section): RedirectResponse
    {
        $existing = Setting::tenantValue($tenant->id, 'business.'.$section);
        if ($request->filled('reason_action')) {
            if (! in_array($section, ['order', 'refund', 'messages'], true)) {
                abort(404);
            }
            $existing['reasons'] = $this->nextReasons($request, $existing['reasons'] ?? [], $section === 'order');
            $this->storeSection($request, $tenant, $section, $existing);

            return redirect()->route('admin.page', ['page' => 'settings', 'section' => $section]);
        }

        $value = match ($section) {
            'payment' => $this->paymentSettings($request, $tenant),
            'vendor' => $this->vendorSettings($request),
            'order' => $this->orderSettings($request, $existing),
            'refund' => [
                'requests_enabled' => $request->boolean('requests_enabled'),
                'reasons' => $existing['reasons'] ?? [],
            ],
            'deliveryman' => $this->deliverymanSettings($request),
            'customer' => $this->customerSettings($request),
            'priority' => [
                'system_default' => $request->boolean('system_default'),
                'system_custom' => $request->boolean('system_custom'),
                'nearby_default' => $request->boolean('nearby_default'),
                'nearby_custom' => $request->boolean('nearby_custom'),
                'recommended_default' => $request->boolean('recommended_default'),
                'recommended_custom' => $request->boolean('recommended_custom'),
                'offers_default' => $request->boolean('offers_default'),
                'offers_custom' => $request->boolean('offers_custom'),
            ],
            'disbursement' => $this->disbursementSettings($request),
            'messages' => [
                'reasons' => $existing['reasons'] ?? [],
            ],
            default => abort(404),
        };
        $this->storeSection($request, $tenant, $section, $value);

        return redirect()->route('admin.page', ['page' => 'settings', 'section' => $section]);
    }

    /**
     * @param  array<string, mixed>  $value
     */
    private function storeSection(Request $request, Tenant $tenant, string $section, array $value): void
    {
        Setting::query()->updateOrCreate(
            ['scope_type' => 'tenant', 'scope_id' => $tenant->id, 'key' => 'business.'.$section],
            ['value' => $value],
        );
        AuditLog::record($request, 'tenant.business_section', 'tenant', $tenant->id, $tenant->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentSettings(Request $request, Tenant $tenant): array
    {
        $customer = Setting::tenantValue($tenant->id, 'business.customer');
        $cod = $request->boolean('cod_enabled');
        $digital = $request->boolean('digital_enabled');
        $offline = $request->boolean('offline_enabled');
        $wallet = (bool) ($customer['wallet_enabled'] ?? false);
        $combined = $request->boolean('combined_enabled') && $wallet && ($cod || $digital || $offline);

        return [
            'cod_enabled' => $cod,
            'digital_enabled' => $digital,
            'offline_enabled' => $offline,
            'combined_enabled' => $combined,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function vendorSettings(Request $request): array
    {
        $data = $request->validate([
            'approval' => ['required', 'in:manual,automatic'],
            'cash_max' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'cash_min' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);

        return [
            'can_cancel' => $request->boolean('can_cancel'),
            'registration_open' => $request->boolean('registration_open'),
            'gallery' => $request->boolean('gallery'),
            'can_edit_products' => $request->boolean('can_edit_products'),
            'can_reply_review' => $request->boolean('can_reply_review'),
            'product_approval' => $request->boolean('product_approval'),
            'approval' => $data['approval'],
            'cash_overflow' => $request->boolean('cash_overflow'),
            'cash_max_minor' => $this->optionalMinor($data['cash_max'] ?? null),
            'cash_min_minor' => $this->optionalMinor($data['cash_min'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    private function orderSettings(Request $request, array $existing): array
    {
        $home = $request->boolean('home_delivery');
        $takeaway = $request->boolean('takeaway');
        $scheduled = $request->boolean('scheduled');
        if (! $home && ! $takeaway && ! $scheduled) {
            throw ValidationException::withMessages([
                'home_delivery' => 'Select at least one order type.',
            ]);
        }

        $data = $request->validate([
            'schedule_hours' => ['nullable', 'integer', 'between:1,168'],
            'notify_type' => ['required', 'in:firebase,manual'],
            'free_delivery' => ['required', 'in:all,threshold'],
            'free_delivery_over' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'confirm_by' => ['required', 'in:store,deliveryman'],
            'packaging_modules' => ['nullable', 'array'],
            'packaging_modules.*' => ['integer'],
        ]);
        $moduleIds = array_map('intval', $data['packaging_modules'] ?? []);
        $allowed = $moduleIds === []
            ? []
            : BusinessModule::query()->whereIn('id', $moduleIds)->pluck('id')->map(fn ($id) => (int) $id)->all();

        return [
            'home_delivery' => $home,
            'takeaway' => $takeaway,
            'scheduled' => $scheduled,
            'schedule_hours' => (int) ($data['schedule_hours'] ?? 1),
            'notify_admin' => $request->boolean('notify_admin'),
            'notify_type' => $data['notify_type'],
            'free_delivery' => $data['free_delivery'],
            'free_delivery_over_minor' => $this->optionalMinor($data['free_delivery_over'] ?? null),
            'packaging_enabled' => $request->boolean('packaging_enabled'),
            'packaging_modules' => array_values($allowed),
            'prescription' => $request->boolean('prescription'),
            'delivery_verification' => $request->boolean('delivery_verification'),
            'confirm_by' => $data['confirm_by'],
            'reasons' => $existing['reasons'] ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function deliverymanSettings(Request $request): array
    {
        $data = $request->validate([
            'max_orders' => ['nullable', 'integer', 'between:1,100'],
            'cash_max' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'cash_min' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'loyalty_points' => ['nullable', 'integer', 'between:0,100000'],
            'referral_reward' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);

        return [
            'store_riders' => $request->boolean('store_riders'),
            'self_registration' => $request->boolean('self_registration'),
            'max_orders' => (int) ($data['max_orders'] ?? 1),
            'can_cancel' => $request->boolean('can_cancel'),
            'tips' => $request->boolean('tips'),
            'show_earnings' => $request->boolean('show_earnings'),
            'photo_required' => $request->boolean('photo_required'),
            'cash_suspend' => $request->boolean('cash_suspend'),
            'cash_max_minor' => $this->optionalMinor($data['cash_max'] ?? null),
            'cash_min_minor' => $this->optionalMinor($data['cash_min'] ?? null),
            'loyalty_points' => (int) ($data['loyalty_points'] ?? 0),
            'referral_reward_minor' => $this->optionalMinor($data['referral_reward'] ?? null),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function customerSettings(Request $request): array
    {
        $data = $request->validate([
            'loyalty_points' => ['nullable', 'integer', 'between:0,100000'],
            'referral_reward' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'referral_discount' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/', 'numeric', 'max:100'],
            'referral_days' => ['nullable', 'integer', 'between:0,365'],
        ]);

        return [
            'registration_required' => $request->boolean('registration_required'),
            'guest_checkout' => $request->boolean('guest_checkout'),
            'food_preference' => $request->boolean('food_preference'),
            'wallet_enabled' => $request->boolean('wallet_enabled'),
            'wallet_refund' => $request->boolean('wallet_refund'),
            'wallet_add_fund' => $request->boolean('wallet_add_fund'),
            'loyalty_points' => (int) ($data['loyalty_points'] ?? 0),
            'referral_reward_minor' => $this->optionalMinor($data['referral_reward'] ?? null),
            'referral_discount_percent' => $this->percentHundredths(isset($data['referral_discount']) ? (string) $data['referral_discount'] : null),
            'referral_days' => (int) ($data['referral_days'] ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function disbursementSettings(Request $request): array
    {
        $data = $request->validate([
            'request_type' => ['required', 'in:manual,automated'],
            'vendor_cadence' => ['required', 'in:daily,weekly,monthly'],
            'vendor_time' => ['nullable', 'date_format:H:i'],
            'vendor_minimum' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'vendor_days' => ['nullable', 'integer', 'between:1,60'],
            'rider_cadence' => ['required', 'in:daily,weekly,monthly'],
            'rider_time' => ['nullable', 'date_format:H:i'],
            'rider_minimum' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'rider_days' => ['nullable', 'integer', 'between:1,60'],
        ]);

        return [
            'request_type' => $data['request_type'],
            'vendor_cadence' => $data['vendor_cadence'],
            'vendor_time' => $data['vendor_time'] ?? '',
            'vendor_minimum_minor' => $this->optionalMinor($data['vendor_minimum'] ?? null),
            'vendor_days' => (int) ($data['vendor_days'] ?? 7),
            'rider_cadence' => $data['rider_cadence'],
            'rider_time' => $data['rider_time'] ?? '',
            'rider_minimum_minor' => $this->optionalMinor($data['rider_minimum'] ?? null),
            'rider_days' => (int) ($data['rider_days'] ?? 7),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $reasons
     * @return array<int, array<string, mixed>>
     */
    private function nextReasons(Request $request, array $reasons, bool $withAudience): array
    {
        $action = (string) $request->input('reason_action');
        if ($action === 'add') {
            $rules = ['reason_text' => ['required', 'string', 'max:150']];
            if ($withAudience) {
                $rules['reason_audience'] = ['required', 'in:customer,vendor,admin'];
            }
            $data = $request->validate($rules);
            $row = ['text' => $data['reason_text'], 'active' => true];
            if ($withAudience) {
                $row['audience'] = $data['reason_audience'];
            }
            $reasons[] = $row;

            return array_values($reasons);
        }

        $index = (int) $request->input('reason_index');
        if (! isset($reasons[$index]) || ! in_array($action, ['toggle', 'delete'], true)) {
            abort(404);
        }
        if ($action === 'delete') {
            unset($reasons[$index]);

            return array_values($reasons);
        }
        $reasons[$index]['active'] = ! (bool) ($reasons[$index]['active'] ?? true);

        return array_values($reasons);
    }

    private function optionalMinor(?string $amount): ?int
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        return Money::toMinor($amount);
    }

    private function percentHundredths(?string $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }
        $value = Money::toMinor($amount);
        if ($value > 10000) {
            throw ValidationException::withMessages([
                'percent' => 'Enter a percent up to 100.',
            ]);
        }

        return $value;
    }

    public function storeVendor(Request $request, TenantContext $context): RedirectResponse
    {
        $tenant = $context->get() ?? ($request->user()?->is_platform_admin ? Tenant::defaultForAdmin() : null);
        if ($tenant === null) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $slug = Str::slug($data['name']);
        if ($slug === '') {
            return back()->withErrors(['name' => 'Enter a store name.'])->withInput();
        }

        $base = $slug;
        $i = 2;
        while (Vendor::query()->where('tenant_id', $tenant->id)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        $vendor = Vendor::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $data['name'],
            'slug' => $slug,
            'status' => 'pending',
        ]);
        AuditLog::record($request, 'vendor.created', 'vendor', $vendor->id, $tenant->id);

        return redirect()->route('admin.page', 'stores');
    }
}
