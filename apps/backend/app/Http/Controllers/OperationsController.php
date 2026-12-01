<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLog;
use App\Domain\Stores\Models\Branch;
use App\Domain\Modules\Models\BusinessModule;
use App\Domain\Categories\Models\Category;
use App\Domain\Products\Models\Product;
use App\Domain\Products\Models\ProductBranchPrice;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Tenants\Models\TenantModule;
use App\Domain\Users\Models\User;
use App\Domain\Stores\Models\Vendor;
use App\Domain\Zones\Models\Zone;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OperationsController extends Controller
{
    public function storeZone(Request $request): RedirectResponse
    {
        $tenant = $this->zoneTenant($request);
        $data = $this->zoneInput($request);
        $zone = Zone::query()->create($this->zoneAttributes($tenant->id, $data));
        AuditLog::record($request, 'zone.created', 'zone', $zone->id, $tenant->id);

        return redirect()->route('admin.page', 'zones');
    }

    public function updateZone(Request $request, Zone $zone): RedirectResponse
    {
        $tenant = $this->zoneTenant($request, $zone);
        $data = $this->zoneInput($request);
        $zone->update($this->zoneAttributes($tenant->id, $data));
        AuditLog::record($request, 'zone.updated', 'zone', $zone->id, $tenant->id);

        return redirect()->route('admin.page', 'zones');
    }

    public function destroyZone(Request $request, Zone $zone): RedirectResponse
    {
        $tenant = $this->zoneTenant($request, $zone);
        $zone->delete();
        AuditLog::record($request, 'zone.deleted', 'zone', $zone->id, $tenant->id);

        return redirect()->route('admin.page', 'zones');
    }

    public function defaultZone(Request $request, Zone $zone): RedirectResponse
    {
        $tenant = $this->zoneTenant($request, $zone);
        DB::transaction(function () use ($tenant, $zone) {
            Zone::query()->where('tenant_id', $tenant->id)->update(['is_default' => false]);
            $zone->update(['is_default' => true]);
        });
        AuditLog::record($request, 'zone.default', 'zone', $zone->id, $tenant->id);

        return redirect()->route('admin.page', 'zones');
    }

    public function statusZone(Request $request, Zone $zone): RedirectResponse
    {
        $tenant = $this->zoneTenant($request, $zone);
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $zone->update(['status' => $data['status']]);
        AuditLog::record($request, 'zone.status', 'zone', $zone->id, $tenant->id);

        return redirect()->route('admin.page', 'zones');
    }

    public function assignModuleZones(Request $request, BusinessModule $module): RedirectResponse
    {
        $tenant = $request->attributes->get('panel_tenant');
        $data = $request->validate([
            'zone_ids' => ['nullable', 'array'],
            'zone_ids.*' => ['integer'],
        ]);
        if ($tenant === null && $request->user()?->is_platform_admin) {
            $zoneIds = Zone::query()->whereIn('id', $data['zone_ids'] ?? [])->pluck('id');
            $module->zones()->sync($zoneIds);
            AuditLog::record($request, 'module.zones', 'business_module', $module->id, null);

            return redirect()->route('admin.page', 'modules');
        }

        $tenant = $this->tenant($request);
        $zoneIds = Zone::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('id', $data['zone_ids'] ?? [])
            ->pluck('id');
        $owned = Zone::query()->where('tenant_id', $tenant->id)->pluck('id');
        DB::table('module_zone')->where('business_module_id', $module->id)->whereIn('zone_id', $owned)->delete();
        $module->zones()->attach($zoneIds);
        AuditLog::record($request, 'module.zones', 'business_module', $module->id, $tenant->id);

        return redirect()->route('admin.page', 'modules');
    }

    public function updateModule(Request $request, BusinessModule $module): RedirectResponse
    {
        $data = $this->moduleDetails($request);
        $module->fill($data);
        $this->storeModuleImages($request, $module);
        $module->save();
        $this->syncModuleVisibility($request, $module);
        AuditLog::record($request, 'module.updated', 'business_module', $module->id, $request->attributes->get('panel_tenant')?->id);

        return redirect()->route('admin.page', 'modules');
    }

    private function moduleDetails(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
            'type' => ['required', 'string', 'max:20', Rule::exists('module_types', 'key')],
            'icon' => ['nullable', 'image', 'mimes:jpeg,png,webp,gif', 'max:2048'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,webp,gif', 'max:4096'],
        ]);

        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'compliance_blocked' => false,
        ];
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

    private function storeModuleImages(Request $request, BusinessModule $module): void
    {
        if ($request->hasFile('icon')) {
            $module->icon_path = $request->file('icon')->store('modules/'.$module->id, 'public');
        }
        if ($request->hasFile('thumbnail')) {
            $module->thumbnail_path = $request->file('thumbnail')->store('modules/'.$module->id, 'public');
        }
    }

    public function assignStoreZones(Request $request, Vendor $vendor): RedirectResponse
    {
        $tenant = $this->tenant($request);
        abort_unless($vendor->tenant_id === $tenant->id, 404);
        $vendor->zones()->sync($this->tenantZoneIds($request, $tenant->id));
        AuditLog::record($request, 'store.zones', 'vendor', $vendor->id, $tenant->id);

        return redirect()->route('admin.page', 'stores');
    }

    public function toggleModule(Request $request): RedirectResponse
    {
        $tenant = $this->zoneTenant($request);
        $data = $request->validate([
            'business_module_id' => ['required', 'integer'],
            'enabled' => ['required', 'boolean'],
        ]);

        $module = BusinessModule::query()->findOrFail($data['business_module_id']);

        TenantModule::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'business_module_id' => $module->id],
            ['enabled' => $data['enabled']],
        );
        AuditLog::record($request, $data['enabled'] ? 'module.enabled' : 'module.disabled', 'business_module', $module->id, $tenant->id);

        return redirect()->route('admin.page', 'modules');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        if (! empty($data['parent_id'])) {
            $parent = Category::query()->where('tenant_id', $tenant->id)->find($data['parent_id']);
            if ($parent === null) {
                abort(404);
            }
        }

        $slug = Str::slug($data['name']);
        $base = $slug !== '' ? $slug : 'category';
        $slug = $base;
        $i = 2;
        while (Category::query()->where('tenant_id', $tenant->id)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        $category = Category::query()->create([
            'tenant_id' => $tenant->id,
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'slug' => $slug,
        ]);
        AuditLog::record($request, 'category.created', 'category', $category->id, $tenant->id);

        return redirect()->route('admin.page', 'categories');
    }

    public function storeBranch(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $vendor = $this->vendorInTenant($request, $tenant->id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $branch = Branch::query()->create([
            'tenant_id' => $tenant->id,
            'vendor_id' => $vendor->id,
            'name' => $data['name'],
            'status' => 'active',
        ]);
        AuditLog::record($request, 'branch.created', 'branch', $branch->id, $tenant->id);

        return redirect()->route($request->routeIs('vendor.*') ? 'vendor.page' : 'admin.page', 'branches');
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $vendor = $request->routeIs('vendor.*')
            ? $request->attributes->get('panel_vendor')
            : Vendor::query()->where('tenant_id', $tenant->id)->findOrFail($request->validate(['vendor_id' => ['required', 'integer']])['vendor_id']);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'vendor_id' => $vendor->id,
            'role' => 'vendor',
        ]);
        AuditLog::record($request, 'staff.created', 'user', $user->id, $tenant->id);

        return redirect()->route($request->routeIs('vendor.*') ? 'vendor.page' : 'admin.page', 'staff');
    }

    public function updateVendorStatus(Request $request, Vendor $vendor): RedirectResponse
    {
        $tenant = $this->tenant($request);
        if ($vendor->tenant_id !== $tenant->id) {
            abort(404);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'active', 'suspended'])],
        ]);
        $vendor->update(['status' => $data['status']]);
        AuditLog::record($request, 'vendor.status', 'vendor', $vendor->id, $tenant->id);

        return redirect()->route('admin.page', 'stores');
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $vendor = $this->vendorInTenant($request, $tenant->id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'sku' => ['required', 'string', 'max:64'],
            'type' => ['required', Rule::in(Product::TYPES)],
            'category_id' => ['required', 'integer'],
            'price' => ['required', 'string'],
            'branch_id' => ['nullable', 'integer'],
        ]);

        $category = Category::query()->where('tenant_id', $tenant->id)->find($data['category_id']);
        if ($category === null) {
            abort(404);
        }

        try {
            $minor = Money::toMinor($data['price']);
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['price' => $exception->getMessage()])->withInput();
        }

        if (Product::query()->where('vendor_id', $vendor->id)->where('sku', $data['sku'])->exists()) {
            return back()->withErrors(['sku' => 'This SKU is already used by the store.'])->withInput();
        }

        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => $data['name'],
            'sku' => $data['sku'],
            'type' => $data['type'],
            'status' => 'pending',
            'price_minor' => $minor,
            'currency_code' => 'INR',
        ]);

        if (! empty($data['branch_id'])) {
            $branch = Branch::query()->where('tenant_id', $tenant->id)->where('vendor_id', $vendor->id)->find($data['branch_id']);
            if ($branch === null) {
                abort(404);
            }
            ProductBranchPrice::query()->create([
                'product_id' => $product->id,
                'branch_id' => $branch->id,
                'price_minor' => $minor,
                'currency_code' => 'INR',
            ]);
        }

        AuditLog::record($request, 'product.created', 'product', $product->id, $tenant->id);

        return redirect()->route($request->routeIs('vendor.*') ? 'vendor.page' : 'admin.page', 'products');
    }

    public function approveProduct(Request $request, Product $product): RedirectResponse
    {
        $tenant = $this->tenant($request);
        if ($product->tenant_id !== $tenant->id) {
            abort(404);
        }

        $product->update(['status' => 'published']);
        AuditLog::record($request, 'product.published', 'product', $product->id, $tenant->id);

        return redirect()->route('admin.page', 'approvals');
    }

    private function zoneInput(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'path' => ['required', 'array', 'min:3'],
            'path.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'path.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'area_m2' => ['nullable', 'numeric', 'min:0'],
            'distance_m' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    private function zoneAttributes(int $tenantId, array $data): array
    {
        return [
            'tenant_id' => $tenantId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'color' => isset($data['color']) ? strtolower($data['color']) : Zone::COLORS[1],
            'status' => $data['status'] ?? 'active',
            'geometry' => $data['path'],
            'area_m2' => $data['area_m2'] ?? null,
            'distance_m' => $data['distance_m'] ?? null,
        ];
    }

    private function tenantZoneIds(Request $request, int $tenantId)
    {
        $data = $request->validate([
            'zone_ids' => ['nullable', 'array'],
            'zone_ids.*' => ['integer'],
        ]);

        return Zone::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $data['zone_ids'] ?? [])
            ->pluck('id');
    }

    private function zoneTenant(Request $request, ?Zone $zone = null)
    {
        $tenant = $request->attributes->get('panel_tenant');
        if ($tenant !== null) {
            if ($zone !== null && $zone->tenant_id !== $tenant->id) {
                abort(404);
            }

            return $tenant;
        }

        if ($request->user()?->is_platform_admin) {
            if ($zone !== null) {
                return $zone->tenant;
            }

            $tenant = Tenant::defaultForAdmin();
            if ($tenant !== null) {
                return $tenant;
            }
        }

        abort(403);
    }

    private function tenant(Request $request)
    {
        $tenant = $request->attributes->get('panel_tenant');
        if ($tenant === null && $request->user()?->is_platform_admin) {
            $tenant = Tenant::defaultForAdmin();
        }
        if ($tenant === null) {
            abort(403);
        }

        return $tenant;
    }

    private function vendorInTenant(Request $request, int $tenantId): Vendor
    {
        if ($request->routeIs('vendor.*')) {
            return $request->attributes->get('panel_vendor');
        }

        $data = $request->validate([
            'vendor_id' => ['required', 'integer'],
        ]);

        return Vendor::query()->where('tenant_id', $tenantId)->findOrFail($data['vendor_id']);
    }
}
