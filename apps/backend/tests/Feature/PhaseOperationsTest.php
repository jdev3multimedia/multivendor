<?php

namespace Tests\Feature;

use App\Domain\Modules\Models\BusinessModule;
use App\Domain\Locale\Models\Country;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderEvent;
use App\Domain\Categories\Models\Category;
use App\Domain\Products\Models\Product;
use App\Domain\Settings\Models\Setting;
use App\Domain\Settings\ThirdPartyConfig;
use App\Domain\Tax\Models\TaxRate;
use App\Domain\Tax\Models\TaxTemplate;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Models\TenantDomain;
use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Users\Models\User;
use App\Domain\Stores\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PhaseOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_writes_an_audit_event(): void
    {
        $user = User::factory()->create(['email' => 'platform@vendora.test', 'is_platform_admin' => true]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertDatabaseHas('audit_events', ['action' => 'auth.login', 'actor_user_id' => $user->id]);
    }

    public function test_vendor_cannot_create_a_category_and_cannot_reuse_a_sku(): void
    {
        [$owner, $seller, $vendor, $category] = $this->market();

        $this->actingAs($seller)->post('/admin/categories', ['name' => 'Stolen'])->assertForbidden();

        $this->actingAs($seller)->post('/vendor/products', [
            'name' => 'Rice',
            'sku' => 'RICE-1',
            'type' => 'simple',
            'category_id' => $category->id,
            'price' => '49.50',
        ])->assertRedirect('/vendor/products');

        $this->actingAs($seller)->post('/vendor/products', [
            'name' => 'Rice again',
            'sku' => 'RICE-1',
            'type' => 'simple',
            'category_id' => $category->id,
            'price' => '10.00',
        ])->assertSessionHasErrors('sku');

        $this->assertDatabaseHas('products', ['sku' => 'RICE-1', 'status' => 'pending', 'price_minor' => 4950]);
    }

    public function test_tenant_admin_publishes_only_their_marketplace_products(): void
    {
        [$owner, $seller, $vendor, $category, $alpha] = $this->market();
        $beta = Tenant::query()->create(['name' => 'Beta', 'slug' => 'beta', 'status' => 'active']);
        $otherVendor = Vendor::query()->create(['tenant_id' => $beta->id, 'name' => 'Other', 'slug' => 'other', 'status' => 'active']);
        $otherCategory = Category::query()->create(['tenant_id' => $beta->id, 'name' => 'Other', 'slug' => 'other']);
        $foreign = Product::query()->create([
            'tenant_id' => $beta->id,
            'vendor_id' => $otherVendor->id,
            'category_id' => $otherCategory->id,
            'name' => 'Secret',
            'sku' => 'SEC-1',
            'type' => 'simple',
            'status' => 'pending',
            'price_minor' => 100,
            'currency_code' => 'INR',
        ]);

        $product = Product::query()->where('sku', 'RICE-1')->first();
        if ($product === null) {
            $product = Product::query()->create([
                'tenant_id' => $alpha->id,
                'vendor_id' => $vendor->id,
                'category_id' => $category->id,
                'name' => 'Rice',
                'sku' => 'RICE-1',
                'type' => 'simple',
                'status' => 'pending',
                'price_minor' => 100,
                'currency_code' => 'INR',
            ]);
        }

        $this->actingAs($seller)->post('/admin/products/'.$product->id.'/approve')->assertForbidden();
        $this->actingAs($owner)->post('/admin/products/'.$foreign->id.'/approve')->assertNotFound();
        $this->actingAs($owner)->post('/admin/products/'.$product->id.'/approve')->assertRedirect();
        $this->assertSame('published', $product->fresh()->status);
        $this->actingAs($owner)->get('/admin/products')->assertOk()->assertDontSee('Secret');
    }

    public function test_admin_can_enable_a_pharmacy_module(): void
    {
        [$owner] = $this->market();
        $pharmacy = BusinessModule::query()->create(['key' => 'pharmacy', 'name' => 'Pharmacy', 'compliance_blocked' => true]);

        $this->actingAs($owner)->post('/admin/modules', [
            'business_module_id' => $pharmacy->id,
            'enabled' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('tenant_modules', ['business_module_id' => $pharmacy->id, 'enabled' => 1]);
    }

    public function test_a_zone_is_independent_and_modules_and_stores_choose_it(): void
    {
        [$owner, $seller, $vendor, $category, $alpha] = $this->market();
        $beta = Tenant::query()->create(['name' => 'Beta', 'slug' => 'beta', 'status' => 'active']);
        $otherStore = Vendor::query()->create(['tenant_id' => $beta->id, 'name' => 'Other', 'slug' => 'other', 'status' => 'active']);
        $grocery = BusinessModule::query()->create(['key' => 'grocery', 'name' => 'Grocery', 'compliance_blocked' => false]);
        $food = BusinessModule::query()->create(['key' => 'food', 'name' => 'Food', 'compliance_blocked' => false]);
        $zone = \App\Domain\Zones\Models\Zone::query()->create([
            'tenant_id' => $beta->id,
            'name' => 'Elsewhere',
            'status' => 'active',
            'geometry' => [
                ['lat' => 1, 'lng' => 1],
                ['lat' => 1, 'lng' => 2],
                ['lat' => 2, 'lng' => 2],
            ],
        ]);

        $this->actingAs($owner)->post('/admin/zones', [
            'name' => 'Central',
            'display_name' => 'Central area',
            'path' => [
                ['lat' => 28.61, 'lng' => 77.20],
                ['lat' => 28.62, 'lng' => 77.22],
                ['lat' => 28.60, 'lng' => 77.23],
            ],
            'area_m2' => '1200.50',
            'distance_m' => '340.25',
            'module_ids' => [$grocery->id],
            'vendor_ids' => [$vendor->id],
        ])->assertRedirect('/admin/zones');

        $central = \App\Domain\Zones\Models\Zone::query()->where('name', 'Central')->first();
        $north = \App\Domain\Zones\Models\Zone::query()->create([
            'tenant_id' => $alpha->id,
            'name' => 'North',
            'status' => 'active',
            'geometry' => [
                ['lat' => 28.7, 'lng' => 77.1],
                ['lat' => 28.8, 'lng' => 77.2],
                ['lat' => 28.7, 'lng' => 77.3],
            ],
        ]);
        $this->assertNotNull($central);
        $this->assertSame($alpha->id, $central->tenant_id);
        $this->assertSame('1200.50', $central->area_m2);
        $this->assertCount(0, $central->modules);
        $this->assertCount(0, $central->vendors);

        $this->actingAs($owner)->post('/admin/modules/'.$grocery->id.'/zones', [
            'zone_ids' => [$central->id, $north->id, $zone->id],
        ])->assertRedirect('/admin/modules');
        $this->actingAs($owner)->post('/admin/modules/'.$food->id.'/zones', [
            'zone_ids' => [$central->id],
        ])->assertRedirect('/admin/modules');
        $this->actingAs($owner)->post('/admin/stores/'.$vendor->id.'/zones', [
            'zone_ids' => [$central->id, $zone->id],
        ])->assertRedirect('/admin/stores');
        $this->actingAs($owner)->post('/admin/stores/'.$otherStore->id.'/zones', [
            'zone_ids' => [$central->id],
        ])->assertNotFound();

        $this->assertEqualsCanonicalizing([$central->id, $north->id], $grocery->zones()->pluck('zones.id')->all());
        $this->assertEqualsCanonicalizing([$central->id], $food->zones()->pluck('zones.id')->all());
        $this->assertEqualsCanonicalizing([$central->id], $vendor->fresh()->zones()->pluck('zones.id')->all());
        $this->assertCount(0, $otherStore->fresh()->zones);

        $this->actingAs($owner)->post('/admin/zones/'.$central->id.'/update', [
            'name' => 'Central renamed',
            'description' => 'Covers the centre.',
            'status' => 'inactive',
            'color' => '#202223',
            'path' => [
                ['lat' => 28.61, 'lng' => 77.20],
                ['lat' => 28.62, 'lng' => 77.22],
                ['lat' => 28.60, 'lng' => 77.23],
            ],
            'area_m2' => '1500',
        ])->assertRedirect('/admin/zones');
        $this->assertSame('Central renamed', $central->fresh()->name);
        $this->assertSame('inactive', $central->fresh()->status);
        $this->actingAs($owner)->post('/admin/zones/'.$zone->id.'/update', [
            'name' => 'Stolen',
            'status' => 'active',
            'color' => '#202223',
            'path' => [
                ['lat' => 1, 'lng' => 1],
                ['lat' => 1, 'lng' => 2],
                ['lat' => 2, 'lng' => 2],
            ],
        ])->assertNotFound();
        $this->actingAs($owner)->post('/admin/zones/'.$central->id.'/default')->assertRedirect('/admin/zones');
        $this->assertTrue((bool) $central->fresh()->is_default);
        $this->assertFalse((bool) $north->fresh()->is_default);
        $this->actingAs($owner)->post('/admin/zones/'.$north->id.'/delete')->assertRedirect('/admin/zones');
        $this->assertDatabaseMissing('zones', ['id' => $north->id]);
        $this->assertEqualsCanonicalizing([$central->id], $grocery->zones()->pluck('zones.id')->all());

        $this->actingAs($owner)->get('/admin/zones')->assertOk()->assertSee('Central renamed')->assertSee('Inactive')->assertSee('Total Coverage');
        $this->actingAs($owner)->get('/admin/zones?edit='.$central->id)->assertOk()->assertSee('Edit zone')->assertSee('Central renamed')->assertSee('Covers the centre.');
        $this->actingAs($owner)->get('/admin/modules')->assertOk()->assertSee('Central renamed')->assertDontSee('North');
        $this->actingAs($owner)->get('/admin/stores')->assertOk()->assertSee('Central');

        $this->actingAs($owner)->post('/admin/zones', [
            'name' => 'Too small',
            'path' => [
                ['lat' => 28.61, 'lng' => 77.20],
                ['lat' => 28.62, 'lng' => 77.22],
            ],
        ])->assertSessionHasErrors('path');
    }

    public function test_platform_admin_opens_the_zone_list_without_choosing_a_marketplace(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $alpha = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        \App\Domain\Zones\Models\Zone::query()->create([
            'tenant_id' => $alpha->id,
            'name' => 'East Zone',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->get('/admin/zones')
            ->assertOk()
            ->assertSee('East Zone')
            ->assertDontSee('Choose a marketplace');
    }

    public function test_platform_admin_opens_modules_without_choosing_a_marketplace(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        BusinessModule::query()->create(['key' => 'grocery', 'name' => 'Grocery', 'compliance_blocked' => false]);

        $this->actingAs($admin)->get('/admin/modules')
            ->assertOk()
            ->assertSee('Grocery')
            ->assertSee('Edit')
            ->assertDontSee('Choose a marketplace');

        $module = BusinessModule::query()->where('key', 'grocery')->first();
        $this->actingAs($admin)->get('/admin/modules?edit='.$module->id)
            ->assertOk()
            ->assertSee('Edit Module')
            ->assertSee('Grocery');

        $this->actingAs($admin)->post('/admin/modules/'.$module->id, [
            'name' => 'Grocery',
            'description' => 'Daily groceries and essentials',
            'type' => 'grocery',
        ])->assertRedirect('/admin/modules');

        $this->assertSame('Daily groceries and essentials', $module->fresh()->description);
        $this->assertSame('grocery', $module->fresh()->type);
    }

    public function test_platform_admin_opens_settings_without_choosing_a_marketplace(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        Tenant::query()->create(['name' => 'Beta', 'slug' => 'beta', 'status' => 'active']);

        $this->actingAs($admin)->get('/admin/settings')
            ->assertOk()
            ->assertSee('Business Info')
            ->assertSee('Payment')
            ->assertSee('Vendor')
            ->assertSee('Order')
            ->assertSee('Refund')
            ->assertSee('Deliveryman')
            ->assertSee('Customer')
            ->assertSee('Priority Setup')
            ->assertSee('Disbursement')
            ->assertSee('Automated Message')
            ->assertSee('Basic information')
            ->assertDontSee('Choose a marketplace')
            ->assertDontSee('Pick one to continue');

        $this->actingAs($admin)->post('/admin/settings', [
            'section' => 'vendor',
            'registration_open' => '1',
            'approval' => 'manual',
        ])->assertRedirect('/admin/settings?section=vendor');

        $saved = \App\Domain\Settings\Models\Setting::query()->where('key', 'business.vendor')->first();
        $this->assertNotNull($saved);
        $this->assertSame('manual', $saved->value['approval']);
        $this->assertTrue($saved->value['registration_open']);

        $this->actingAs($admin)->post('/admin/settings', [
            'section' => 'business',
            'name' => 'Alpha',
            'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR',
            'time_format' => '24',
            'symbol_position' => 'before',
            'decimal_places' => '2',
            'business_model' => 'commission',
            'commission_percent' => '10.00',
            'additional_charge_type' => 'fixed',
        ])->assertRedirect('/admin/settings?section=business');

        $profile = \App\Domain\Settings\Models\Setting::query()->where('key', 'business.profile')->first();
        $this->assertSame('commission', $profile->value['business_model']);
        $this->assertSame(1000, $profile->value['commission_percent']);

        $this->actingAs($admin)->post('/admin/settings', [
            'section' => 'refund',
            'reason_action' => 'add',
            'reason_text' => 'Item is broken',
        ])->assertRedirect('/admin/settings?section=refund');

        $this->actingAs($admin)->get('/admin/settings?section=refund')
            ->assertOk()
            ->assertSee('Item is broken');

        $this->actingAs($admin)->get('/admin/settings?section=payment')
            ->assertOk()
            ->assertSee('Cash on delivery')
            ->assertSee('Offline payment');

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertDontSee('Choose a marketplace');
    }

    public function test_platform_admin_publishes_a_tax_template(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);

        $this->actingAs($admin)->get('/admin/create-taxes')
            ->assertOk()
            ->assertSee('Add category')
            ->assertSee('No taxes yet')
            ->assertDontSee('Nothing here yet');

        $this->actingAs($admin)->post('/admin/taxes', [
            'regime' => 'gst',
            'coverage' => 'national',
            'rate_percent' => '12.5',
            'is_active' => '1',
        ])->assertRedirect('/admin/create-taxes');

        $this->actingAs($admin)->get('/admin/create-taxes')
            ->assertSee('GST National')
            ->assertSee('12.5%');

        $this->actingAs($admin)->post('/admin/taxes', [
            'regime' => 'vat',
            'coverage' => 'international',
            'rate_percent' => '5',
        ])->assertRedirect('/admin/create-taxes');

        $this->actingAs($admin)->get('/admin/create-taxes')
            ->assertSee('VAT')
            ->assertSee('International');

        $this->actingAs($admin)->post('/admin/taxes', [
            'regime' => 'gst',
            'coverage' => 'national',
            'rate_percent' => '9',
        ])->assertSessionHasErrors('regime');

        BusinessModule::query()->create(['key' => 'grocery', 'name' => 'Grocery', 'compliance_blocked' => false]);

        $this->actingAs($admin)->get('/admin/setup-taxes')
            ->assertOk()
            ->assertSee('Setup Tax Calculation')
            ->assertSee('Grocery')
            ->assertSee('GST National (12.5%)');

        $member = User::factory()->create(['is_platform_admin' => false]);
        $this->actingAs($member)->post('/admin/taxes', [
            'regime' => 'vat',
            'coverage' => 'national',
        ])->assertForbidden();
    }

    public function test_remaining_lld_tables_store_tax_settings_and_order_history(): void
    {
        foreach ([
            'tax_rates', 'tax_categories', 'vendor_tax_profiles', 'invoice_lines', 'document_sequences',
            'settings', 'order_events', 'rider_vehicles', 'reconciliations', 'payment_gateways', 'payment_gateway_currencies',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }

        $this->assertDatabaseHas('payment_gateways', ['code' => 'cod']);
        $this->assertDatabaseHas('payment_gateway_currencies', ['currency_code' => 'INR']);

        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $template = TaxTemplate::query()->create(['name' => 'GST', 'slug' => 'gst-national', 'regime' => 'gst', 'coverage' => 'national']);
        $india = Country::query()->where('iso2', 'IN')->firstOrFail();
        TaxRate::query()->create([
            'tax_template_id' => $template->id,
            'country_id' => $india->id,
            'rate_percent' => '18.000',
            'effective_from' => '2026-04-01',
        ]);
        Setting::query()->create([
            'scope_type' => 'platform',
            'scope_id' => 0,
            'key' => 'maintenance',
            'value' => ['enabled' => false],
            'is_locked' => true,
        ]);
        $order = Order::query()->create([
            'tenant_id' => $tenant->id,
            'number' => 'ORD-LLD',
            'status' => 'paid',
            'currency_code' => 'INR',
            'merchandise_minor' => 1000,
            'discount_minor' => 0,
            'total_minor' => 1000,
            'customer_name' => 'Asha',
            'customer_email' => 'asha@example.com',
            'idempotency_key' => 'lld-order',
        ]);
        OrderEvent::query()->create(['order_id' => $order->id, 'status' => 'paid', 'note' => 'Payment received']);

        $this->assertDatabaseHas('tax_rates', ['tax_template_id' => $template->id, 'rate_percent' => '18.000']);
        $this->assertDatabaseHas('settings', ['scope_type' => 'platform', 'key' => 'maintenance', 'is_locked' => true]);
        $this->assertDatabaseHas('order_events', ['order_id' => $order->id, 'status' => 'paid']);
    }

    public function test_locale_catalogs_cover_countries_currencies_and_languages(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);

        $this->assertDatabaseHas('countries', ['iso2' => 'IN', 'currency_code' => 'INR']);
        $this->assertDatabaseHas('countries', ['iso2' => 'AE', 'currency_code' => 'AED']);
        $this->assertDatabaseHas('currencies', ['code' => 'USD', 'minor_units' => 2]);
        $this->assertDatabaseHas('languages', ['code' => 'ar', 'direction' => 'rtl']);
        $this->assertDatabaseHas('fx_rates', ['base_currency' => 'USD', 'quote_currency' => 'INR', 'source' => 'seed']);

        $this->actingAs($admin)->get('/admin/language-setup')
            ->assertOk()
            ->assertSee('India')
            ->assertSee('INR')
            ->assertSee('العربية')
            ->assertSee('RTL');
    }

    public function test_new_commerce_tables_can_be_recorded_from_the_admin(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $module = BusinessModule::query()->create(['key' => 'grocery', 'name' => 'Grocery', 'compliance_blocked' => false]);
        $session = ['acting_module_id' => $module->id];
        $order = Order::query()->create([
            'tenant_id' => $tenant->id,
            'number' => 'ORD-1',
            'status' => 'paid',
            'currency_code' => 'INR',
            'merchandise_minor' => 1000,
            'discount_minor' => 0,
            'total_minor' => 1000,
            'customer_name' => 'Asha',
            'customer_email' => 'asha@example.com',
            'idempotency_key' => 'order-1',
        ]);

        $this->actingAs($admin)->withSession($session)->post('/admin/addresses', [
            'label' => 'Home',
            'line' => '12 Market Road',
            'city' => 'Delhi',
        ])->assertRedirect('/admin/addresses');
        $this->actingAs($admin)->withSession($session)->get('/admin/addresses')->assertOk()->assertSee('12 Market Road');

        $this->actingAs($admin)->withSession($session)->post('/admin/refunds', [
            'order_id' => $order->id,
            'amount' => '20.00',
            'reason' => 'Too much',
        ])->assertSessionHasErrors('amount');

        $this->actingAs($admin)->withSession($session)->post('/admin/refunds', [
            'order_id' => $order->id,
            'amount' => '5.00',
            'reason' => 'Missing item',
        ])->assertRedirect('/admin/refunds');
        $this->actingAs($admin)->withSession($session)->get('/admin/refunds')->assertOk()->assertSee('Missing item')->assertSee('INR 5.00');
    }

    public function test_subscription_pages_list_packages_and_save_settings(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);

        $this->actingAs($admin)->post('/admin/plans', [
            'name' => 'Special',
            'price' => '100.00',
            'duration_days' => 60,
            'is_active' => '1',
        ])->assertRedirect('/admin/plans');

        $this->actingAs($admin)->get('/admin/plans')
            ->assertOk()
            ->assertSee('Special')
            ->assertSee('60 days')
            ->assertSee('INR 100.00');

        $this->actingAs($admin)->get('/admin/subscribers')
            ->assertOk()
            ->assertSee('Subscriber list')
            ->assertSee('No subscribers yet');

        $this->actingAs($admin)->post('/admin/subscription-settings', [
            'section' => 'trial',
            'trial_enabled' => '1',
            'trial_days' => 45,
        ])->assertRedirect('/admin/billing');

        $this->actingAs($admin)->get('/admin/billing')
            ->assertOk()
            ->assertSee('Enable free trial')
            ->assertSee('"trialDays":45', false);
    }

    public function test_config_pages_save_and_empty_pages_share_one_state(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);

        $this->actingAs($admin)->get('/admin/email-templates')
            ->assertOk()
            ->assertSee('From name')
            ->assertDontSee('not stored yet');

        $this->actingAs($admin)->post('/admin/third-party', [
            'tab' => 'email',
            'return' => 'email-templates',
            'from_name' => 'Vendora Mail',
            'from_email' => 'hello@vendora.test',
            'reply_to' => 'hello@vendora.test',
        ])->assertRedirect('/admin/email-templates');

        $this->actingAs($admin)->get('/admin/email-templates')->assertSee('Vendora Mail');
        $stored = Setting::query()->where('scope_type', 'platform')->where('key', 'third_party.email')->first();
        $this->assertNotNull($stored);
        $this->assertStringNotContainsString('Vendora Mail', json_encode($stored->value));
        $this->assertSame('Vendora Mail', ThirdPartyConfig::get('email')['from_name']);
        $this->actingAs($admin)->get('/admin/gallery')->assertOk()->assertSee('Nothing here yet');
        $this->actingAs($admin)->get('/admin/clean-database')->assertOk()->assertSee('does not delete records');
        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertSee('Save information')->assertSee('Basic information');

        $module = BusinessModule::query()->create(['key' => 'grocery', 'name' => 'Grocery', 'compliance_blocked' => false]);
        $this->actingAs($admin)->withSession(['acting_module_id' => $module->id])
            ->get('/admin/suborders')->assertOk()->assertSee('Vendor suborders');
        $this->actingAs($admin)->withSession(['acting_module_id' => $module->id])
            ->get('/admin/cancellations')->assertOk()->assertSee('Cancellations');
    }

    public function test_platform_admin_walks_the_admin_journey_without_a_module(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        Vendor::query()->create(['tenant_id' => $tenant->id, 'name' => 'Fresh', 'slug' => 'fresh', 'status' => 'pending']);

        $this->actingAs($admin)->get('/admin')
            ->assertRedirect('/admin/settings');
        $this->actingAs($admin)->get('/admin/settings')
            ->assertOk()
            ->assertSee('Basic information');

        $this->actingAs($admin)->post('/admin/module', ['panel_context' => 'dispatch'])
            ->assertRedirect('/admin/dispatch');
        $this->actingAs($admin)->get('/admin/dispatch')->assertOk()->assertSee('Dispatch');
        $this->actingAs($admin)->get('/admin')->assertRedirect('/admin/dispatch');
        $this->actingAs($admin)->post('/admin/module')->assertRedirect('/admin/settings');
        $this->actingAs($admin)->get('/admin')->assertRedirect('/admin/settings');
        $this->actingAs($admin)->get('/admin/stores')->assertRedirect('/admin/settings');

        $module = BusinessModule::query()->create(['key' => 'grocery', 'name' => 'Grocery', 'type' => 'grocery', 'compliance_blocked' => false]);
        $session = ['acting_module_id' => $module->id];

        foreach ([
            '/admin/stores' => 'Fresh',
            '/admin/parent-orders' => 'Orders',
            '/admin/refunds' => 'Order refunds',
            '/admin/crm' => 'Customers',
            '/admin/support' => 'Support',
            '/admin/wallets' => 'Wallets',
            '/admin/ledger' => 'Ledger',
            '/admin/commissions' => 'Commissions',
            '/admin/settlements' => 'Settlements',
            '/admin/invoices' => 'Invoices',
            '/admin/withdrawals' => 'Withdrawals',
            '/admin/coupons' => 'Coupons',
            '/admin/campaigns' => 'Campaigns',
            '/admin/ads' => 'Banners',
            '/admin/reports' => 'Paid totals',
        ] as $url => $text) {
            $this->actingAs($admin)->withSession($session)->get($url)->assertOk()->assertSee($text);
        }

        $this->actingAs($admin)->post('/admin/campaigns', [
            'name' => 'Weekend',
            'budget' => '100.00',
            'currency_code' => 'INR',
        ])->assertRedirect('/admin/campaigns');

        $this->assertDatabaseHas('campaigns', [
            'tenant_id' => $tenant->id,
            'name' => 'Weekend',
            'budget_minor' => 10000,
            'status' => 'draft',
        ]);
    }

    private function market(): array
    {
        $alpha = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        TenantDomain::query()->create(['tenant_id' => $alpha->id, 'host' => 'alpha.test', 'type' => 'subdomain', 'status' => 'active']);
        $vendor = Vendor::query()->create(['tenant_id' => $alpha->id, 'name' => 'Fresh', 'slug' => 'fresh', 'status' => 'active']);
        $owner = User::factory()->create();
        $seller = User::factory()->create();
        TenantMembership::query()->create(['tenant_id' => $alpha->id, 'user_id' => $owner->id, 'role' => 'tenant_admin']);
        TenantMembership::query()->create(['tenant_id' => $alpha->id, 'user_id' => $seller->id, 'role' => 'vendor', 'vendor_id' => $vendor->id]);
        $category = Category::query()->create(['tenant_id' => $alpha->id, 'name' => 'Groceries', 'slug' => 'groceries']);

        return [$owner, $seller, $vendor, $category, $alpha];
    }
}
