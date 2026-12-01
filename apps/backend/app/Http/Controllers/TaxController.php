<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLog;
use App\Domain\Tax\Models\TaxSetup;
use App\Domain\Tax\Models\TaxTemplate;
use App\Domain\Tenants\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TaxController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->is_platform_admin, 403);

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

        $data = $request->validate([
            'price_mode' => ['required', Rule::in(['inclusive', 'exclusive'])],
            'order_tax_template_id' => ['nullable', 'integer'],
            'prescription_tax_template_id' => ['nullable', 'integer'],
            'packaging_tax_template_id' => ['nullable', 'integer'],
        ]);
        $active = TaxTemplate::query()->where('is_active', true)->pluck('id');
        foreach (['order_tax_template_id', 'prescription_tax_template_id', 'packaging_tax_template_id'] as $field) {
            if (! empty($data[$field]) && ! $active->contains((int) $data[$field])) {
                return back()->withErrors([$field => 'Choose an active tax.'])->withInput();
            }
        }

        TaxSetup::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'vendor_calculation_enabled' => $request->boolean('vendor_calculation_enabled'),
                'price_mode' => $data['price_mode'],
                'order_tax_template_id' => $data['order_tax_template_id'] ?: null,
                'prescription_tax_template_id' => $data['prescription_tax_template_id'] ?: null,
                'packaging_enabled' => $request->boolean('packaging_enabled'),
                'packaging_tax_template_id' => $data['packaging_tax_template_id'] ?: null,
            ],
        );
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
