<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLog;
use App\Domain\Modules\Models\BusinessModule;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Models\TenantModule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PanelContextController extends Controller
{
    public function switch(Request $request): RedirectResponse
    {
        if (! $request->user()->is_platform_admin) {
            abort(403);
        }

        if (! $request->filled('tenant_id')) {
            $request->session()->forget('acting_tenant_id');

            return back();
        }

        $data = $request->validate([
            'tenant_id' => ['integer'],
        ]);

        $tenant = Tenant::query()->where('id', $data['tenant_id'])->where('status', 'active')->first();
        if ($tenant === null) {
            abort(404);
        }

        $request->session()->put('acting_tenant_id', $tenant->id);
        AuditLog::record($request, 'tenant.context', 'tenant', $tenant->id, $tenant->id);

        return back();
    }

    public function switchModule(Request $request): RedirectResponse
    {
        if ($request->input('panel_context') === 'dispatch') {
            $request->session()->forget('acting_module_id');
            $request->session()->put('acting_context', 'dispatch');

            return redirect()->route('admin.page', 'dispatch');
        }

        $request->session()->forget('acting_context');

        if (! $request->filled('business_module_id')) {
            $request->session()->forget('acting_module_id');

            return redirect()->route('admin.page', 'settings');
        }

        $data = $request->validate([
            'business_module_id' => ['integer'],
        ]);

        $module = BusinessModule::query()
            ->where('id', $data['business_module_id'])
            ->first();
        if ($module === null) {
            abort(404);
        }

        $request->session()->put('acting_module_id', $module->id);
        AuditLog::record($request, 'module.context', 'business_module', $module->id, $request->attributes->get('panel_tenant')?->id);

        return redirect()->route('admin.dashboard');
    }

    public function storeModule(Request $request): RedirectResponse
    {
        if (! $request->user()->is_platform_admin) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
            'type' => ['required', 'string', 'max:20', Rule::exists('module_types', 'key')],
            'icon' => ['nullable', 'image', 'mimes:jpeg,png,webp,gif', 'max:2048'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,webp,gif', 'max:4096'],
        ]);
        $key = \Illuminate\Support\Str::slug($data['name']);
        if ($key === '' || BusinessModule::query()->where('key', $key)->exists()) {
            return back()->withErrors(['name' => 'Choose a different module name.'])->withInput();
        }

        $module = BusinessModule::query()->create([
            'key' => $key,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'compliance_blocked' => false,
        ]);
        if ($request->hasFile('icon')) {
            $module->icon_path = $request->file('icon')->store('modules/'.$module->id, 'public');
        }
        if ($request->hasFile('thumbnail')) {
            $module->thumbnail_path = $request->file('thumbnail')->store('modules/'.$module->id, 'public');
        }
        $module->save();
        $this->syncModuleVisibility($request, $module);
        AuditLog::record($request, 'module.created', 'business_module', $module->id, $request->attributes->get('panel_tenant')?->id);

        return redirect()->route('admin.page', 'modules');
    }

    private function syncModuleVisibility(Request $request, BusinessModule $module): void
    {
        $tenant = $request->attributes->get('panel_tenant');
        if ($tenant === null && $request->user()?->is_platform_admin) {
            $tenant = Tenant::defaultForAdmin();
        }
        if ($tenant === null) {
            return;
        }

        TenantModule::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'business_module_id' => $module->id],
            ['enabled' => $request->boolean('visible')],
        );
    }
}
