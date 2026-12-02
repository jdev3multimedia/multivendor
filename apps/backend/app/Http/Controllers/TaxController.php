<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLog;
use App\Domain\Locale\Models\Currency;
use App\Domain\Modules\Models\BusinessModule;
use App\Domain\Tax\Models\ModuleTaxSetup;
use App\Domain\Tax\Models\TaxSetup;
use App\Domain\Tax\Models\TaxTemplate;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TaxController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->is_platform_admin, 403);
        if ($request->filled('name')) {
            return $this->storeNamed($request);
        }

        $data = $request->validate([
            'regime' => ['required', Rule::in(['gst', 'vat'])],
            'coverage' => ['required', Rule::in(['national', 'international'])],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (TaxTemplate::query()->where('regime', $data['regime'])->where('coverage', $data['coverage'])->exists()) {
            return back()->withErrors(['regime' => 'That tax option is already added.'])->withInput();
        }

        $label = strtoupper($data['regime']);
        $slug = $data['regime'].'-'.$data['coverage'];
        $names = $this->componentsFor($data['regime'], $data['coverage']);

        $active = $request->boolean('is_active');
        $template = DB::transaction(function () use ($data, $label, $slug, $names, $active) {
            $template = TaxTemplate::query()->create([
                'name' => $label,
                'slug' => $slug,
                'regime' => $data['regime'],
                'coverage' => $data['coverage'],
                'rate_percent' => $data['rate_percent'],
                'is_active' => $active,
            ]);
            foreach ($names as $position => $name) {
                $template->components()->create([
                    'name' => $name,
                    'position' => $position,
                ]);
            }

            return $template;
        });

        AuditLog::record($request, 'tax.template_created', 'tax_template', $template->id);

        return redirect()->route('admin.page', 'create-taxes');
    }

    public function update(Request $request, TaxTemplate $taxTemplate): RedirectResponse
    {
        abort_unless($request->user()?->is_platform_admin, 403);
        if ($request->filled('name')) {
            return $this->updateNamed($request, $taxTemplate);
        }

        $data = $request->validate([
            'regime' => ['required', Rule::in(['gst', 'vat'])],
            'coverage' => ['required', Rule::in(['national', 'international'])],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $taken = TaxTemplate::query()
            ->where('regime', $data['regime'])
            ->where('coverage', $data['coverage'])
            ->whereKeyNot($taxTemplate->id)
            ->exists();
        if ($taken) {
            return back()->withErrors(['regime' => 'That tax option is already added.'])->withInput();
        }

        $names = $this->componentsFor($data['regime'], $data['coverage']);
        DB::transaction(function () use ($request, $taxTemplate, $data, $names) {
            $taxTemplate->update([
                'name' => strtoupper($data['regime']),
                'slug' => $data['regime'].'-'.$data['coverage'],
                'regime' => $data['regime'],
                'coverage' => $data['coverage'],
                'rate_percent' => $data['rate_percent'],
                'is_active' => $request->boolean('is_active'),
            ]);
            $taxTemplate->components()->delete();
            foreach ($names as $position => $name) {
                $taxTemplate->components()->create([
                    'name' => $name,
                    'position' => $position,
                ]);
            }
        });
        AuditLog::record($request, 'tax.template_updated', 'tax_template', $taxTemplate->id);

        return redirect()->route('admin.page', 'create-taxes');
    }

    public function status(Request $request, TaxTemplate $taxTemplate): RedirectResponse
    {
        abort_unless($request->user()?->is_platform_admin, 403);
        $taxTemplate->update(['is_active' => $request->boolean('is_active')]);
        AuditLog::record($request, 'tax.template_status', 'tax_template', $taxTemplate->id);

        return redirect()->route('admin.page', 'create-taxes');
    }

    public function updateSetup(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->is_platform_admin, 403);
        $tenant = $request->attributes->get('panel_tenant') ?? Tenant::defaultForAdmin();
        abort_unless($tenant !== null, 403);

        if ($request->filled('apply_using')) {
            return $this->updateSimpleSetup($request, $tenant);
        }

        $data = $request->validate([
            'price_mode' => ['required', Rule::in(['inclusive', 'exclusive'])],
            'module_tax' => ['nullable', 'array'],
            'module_tax.*' => ['nullable', 'integer'],
        ]);
        $moduleIds = BusinessModule::query()->pluck('id')->map(fn ($id) => (int) $id);
        $active = TaxTemplate::query()->where('is_active', true)->pluck('id');
        $choices = is_array($data['module_tax'] ?? null) ? $data['module_tax'] : [];
        foreach ($choices as $moduleId => $templateId) {
            if (! $moduleIds->contains((int) $moduleId)) {
                return back()->withErrors(['module_tax' => 'Choose a module from this marketplace.'])->withInput();
            }
            if ($templateId !== null && $templateId !== '' && ! $active->contains((int) $templateId)) {
                return back()->withErrors(['module_tax' => 'Choose an active tax.'])->withInput();
            }
        }

        TaxSetup::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'vendor_calculation_enabled' => $request->boolean('vendor_calculation_enabled'),
                'price_mode' => $data['price_mode'],
                'apply_using' => 'category',
            ],
        );
        foreach ($moduleIds as $moduleId) {
            $templateId = $choices[$moduleId] ?? $choices[(string) $moduleId] ?? null;
            ModuleTaxSetup::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'business_module_id' => $moduleId],
                ['tax_template_id' => $templateId ? (int) $templateId : null],
            );
        }
        AuditLog::record($request, 'tax.setup_updated', 'tax_setup', null, $tenant->id);

        return redirect()->route('admin.page', 'setup-taxes');
    }

    public function destroy(Request $request, TaxTemplate $taxTemplate): RedirectResponse
    {
        abort_unless($request->user()?->is_platform_admin, 403);
        $taxTemplate->delete();
        AuditLog::record($request, 'tax.template_deleted', 'tax_template', $taxTemplate->id);

        return redirect()->route('admin.page', 'create-taxes');
    }

    public function storeCurrency(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->is_platform_admin, 403);
        $data = $this->currencyInput($request, null);
        $currency = Currency::query()->create($data + ['minor_units' => 2, 'rounding_mode' => 'half_up']);
        AuditLog::record($request, 'currency.created', 'currency', null);

        return redirect()->route('admin.page', 'create-taxes')->with('status', $currency->code.' added.');
    }

    public function updateCurrency(Request $request, Currency $currency): RedirectResponse
    {
        abort_unless($request->user()?->is_platform_admin, 403);
        $currency->update($this->currencyInput($request, $currency));
        AuditLog::record($request, 'currency.updated', 'currency', null);

        return redirect()->route('admin.page', 'create-taxes');
    }

    public function currencyStatus(Request $request, Currency $currency): RedirectResponse
    {
        abort_unless($request->user()?->is_platform_admin, 403);
        $currency->update(['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.page', 'create-taxes');
    }

    private function storeNamed(Request $request): RedirectResponse
    {
        $data = $this->namedInput($request, null);
        $template = DB::transaction(function () use ($request, $data) {
            $template = TaxTemplate::query()->create($data + [
                'regime' => null,
                'coverage' => null,
                'is_active' => $request->boolean('is_active', true),
            ]);
            $template->components()->create(['name' => $data['name'], 'position' => 0]);

            return $template;
        });
        AuditLog::record($request, 'tax.template_created', 'tax_template', $template->id);

        return redirect()->route('admin.page', 'create-taxes');
    }

    private function updateNamed(Request $request, TaxTemplate $taxTemplate): RedirectResponse
    {
        $data = $this->namedInput($request, $taxTemplate);
        DB::transaction(function () use ($request, $taxTemplate, $data) {
            $taxTemplate->update($data + ['is_active' => $request->boolean('is_active')]);
            $taxTemplate->components()->delete();
            $taxTemplate->components()->create(['name' => $data['name'], 'position' => 0]);
        });
        AuditLog::record($request, 'tax.template_updated', 'tax_template', $taxTemplate->id);

        return redirect()->route('admin.page', 'create-taxes');
    }

    private function namedInput(Request $request, ?TaxTemplate $current): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'rate_kind' => ['required', Rule::in(['percentage', 'fixed'])],
            'price_mode' => ['nullable', Rule::in(['inclusive', 'exclusive'])],
            'rate_percent' => ['nullable', 'numeric', 'min:0', 'max:100', 'required_if:rate_kind,percentage'],
            'amount' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/', 'required_if:rate_kind,fixed'],
            'currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code', 'required_if:rate_kind,fixed'],
        ]);
        $slug = Str::slug($data['name']);
        $taken = TaxTemplate::query()->where('slug', $slug)->when($current, fn ($query) => $query->whereKeyNot($current->id))->exists();
        if ($slug === '' || $taken) {
            throw \Illuminate\Validation\ValidationException::withMessages(['name' => 'That tax name is already used.']);
        }
        $percentage = $data['rate_kind'] === 'percentage';

        return [
            'name' => $data['name'],
            'slug' => $slug,
            'rate_kind' => $data['rate_kind'],
            'price_mode' => $data['price_mode'] ?? 'exclusive',
            'rate_percent' => $percentage ? $data['rate_percent'] : null,
            'amount_minor' => $percentage ? null : Money::toMinor((string) $data['amount']),
            'currency_code' => $percentage ? null : strtoupper($data['currency_code']),
        ];
    }

    private function updateSimpleSetup(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'apply_using' => ['required', Rule::in(['category', 'custom'])],
            'order_tax_template_id' => ['nullable', 'integer'],
            'rate_kind' => ['required', Rule::in(['percentage', 'fixed'])],
            'rate_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'amount' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'price_mode' => ['required', Rule::in(['inclusive', 'exclusive'])],
            'currency_code' => ['nullable', 'string', 'size:3'],
        ]);
        if ($data['apply_using'] === 'category' && ! empty($data['order_tax_template_id']) && ! TaxTemplate::query()->where('is_active', true)->whereKey($data['order_tax_template_id'])->exists()) {
            return back()->withErrors(['order_tax_template_id' => 'Choose an active tax.'])->withInput();
        }
        $percentage = $data['rate_kind'] === 'percentage';
        TaxSetup::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'apply_using' => $data['apply_using'],
                'price_mode' => $data['price_mode'],
                'order_tax_template_id' => $data['order_tax_template_id'] ?: null,
                'custom_rate_kind' => $data['rate_kind'],
                'custom_rate_percent' => $percentage ? ($data['rate_percent'] ?? null) : null,
                'custom_amount_minor' => ! $percentage && ($data['amount'] ?? '') !== '' ? Money::toMinor((string) $data['amount']) : null,
            ],
        );
        AuditLog::record($request, 'tax.setup_updated', 'tax_setup', null, $tenant->id);

        return redirect()->route('admin.page', 'setup-taxes');
    }

    private function currencyInput(Request $request, ?Currency $current): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:3', 'alpha', Rule::unique('currencies', 'code')->ignore($current?->code, 'code')],
            'name' => ['required', 'string', 'max:80'],
            'symbol' => ['required', 'string', 'max:8'],
            'symbol_position' => ['required', Rule::in(['before', 'after'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return [
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'symbol' => $data['symbol'],
            'symbol_position' => $data['symbol_position'],
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    /**
     * @return list<string>
     */
    private function componentsFor(string $regime, string $coverage): array
    {
        if ($regime === 'gst' && $coverage === 'national') {
            return ['CGST', 'SGST'];
        }
        if ($regime === 'gst') {
            return ['IGST'];
        }

        return ['VAT'];
    }
}
