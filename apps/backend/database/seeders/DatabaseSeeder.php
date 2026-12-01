<?php

namespace Database\Seeders;

use App\Domain\Inventory\InventoryService;
use App\Domain\Stores\Models\Branch;
use App\Domain\Modules\Models\BusinessModule;
use App\Domain\Categories\Models\Category;
use App\Domain\Products\Models\Product;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Models\TenantDomain;
use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Users\Models\User;
use App\Domain\Stores\Models\Vendor;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = 'password';

        User::query()->updateOrCreate(
            ['email' => 'platform@vendora.test'],
            ['name' => 'Platform Admin', 'password' => $password, 'is_platform_admin' => true],
        );

        $alpha = Tenant::query()->updateOrCreate(
            ['slug' => 'alpha'],
            ['name' => 'Alpha Market', 'status' => 'active'],
        );
        TenantDomain::query()->updateOrCreate(
            ['host' => 'alpha.test'],
            ['tenant_id' => $alpha->id, 'type' => 'subdomain', 'status' => 'active'],
        );

        $beta = Tenant::query()->updateOrCreate(
            ['slug' => 'beta'],
            ['name' => 'Beta Market', 'status' => 'active'],
        );
        TenantDomain::query()->updateOrCreate(
            ['host' => 'beta.test'],
            ['tenant_id' => $beta->id, 'type' => 'subdomain', 'status' => 'active'],
        );

        $store = Vendor::query()->updateOrCreate(
            ['tenant_id' => $alpha->id, 'slug' => 'fresh-basket'],
            ['name' => 'Fresh Basket', 'status' => 'active'],
        );

        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@alpha.test'],
            ['name' => 'Alpha Owner', 'password' => $password, 'is_platform_admin' => false],
        );
        TenantMembership::query()->updateOrCreate(
            ['tenant_id' => $alpha->id, 'user_id' => $owner->id, 'role' => 'tenant_admin'],
            ['vendor_id' => null],
        );

        $seller = User::query()->updateOrCreate(
            ['email' => 'seller@alpha.test'],
            ['name' => 'Fresh Basket Seller', 'password' => $password, 'is_platform_admin' => false],
        );
        TenantMembership::query()->updateOrCreate(
            ['tenant_id' => $alpha->id, 'user_id' => $seller->id, 'role' => 'vendor'],
            ['vendor_id' => $store->id],
        );

        foreach ([
            ['ecommerce', 'Ecommerce', false],
            ['grocery', 'Grocery', false],
            ['food', 'Food', false],
            ['pharmacy', 'Pharmacy', false],
        ] as [$key, $name, $blocked]) {
            BusinessModule::query()->updateOrCreate(
                ['key' => $key],
                ['name' => $name, 'compliance_blocked' => $blocked],
            );
        }

        Category::query()->updateOrCreate(
            ['tenant_id' => $alpha->id, 'slug' => 'groceries'],
            ['name' => 'Groceries', 'parent_id' => null],
        );

        $branch = Branch::query()->updateOrCreate(
            ['tenant_id' => $alpha->id, 'vendor_id' => $store->id, 'name' => 'Main branch'],
            ['status' => 'active'],
        );
        $category = Category::query()->where('tenant_id', $alpha->id)->where('slug', 'groceries')->first();
        $product = Product::query()->updateOrCreate(
            ['vendor_id' => $store->id, 'sku' => 'RICE-1'],
            [
                'tenant_id' => $alpha->id,
                'category_id' => $category->id,
                'name' => 'Rice 1kg',
                'type' => 'simple',
                'status' => 'published',
                'price_minor' => 4900,
                'currency_code' => 'INR',
            ],
        );
        if (\App\Domain\Inventory\Models\InventoryItem::query()->where('branch_id', $branch->id)->where('product_id', $product->id)->doesntExist()) {
            app(InventoryService::class)->receive($alpha->id, $branch->id, $product->id, 25, 'seed');
        }

        $seller->update(['api_token' => 'seller-demo-token']);
    }
}
