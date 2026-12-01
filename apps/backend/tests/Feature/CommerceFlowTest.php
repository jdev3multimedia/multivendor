<?php

namespace Tests\Feature;

use App\Domain\Checkout\CheckoutService;
use App\Domain\Orders\FulfilmentService;
use App\Domain\Inventory\InventoryService;
use App\Domain\Stores\Models\Branch;
use App\Domain\Promotions\Models\Coupon;
use App\Domain\Delivery\Models\DeliveryAssignment;
use App\Domain\Orders\Models\Order;
use App\Domain\Products\Models\Product;
use App\Domain\Delivery\Models\Rider;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Models\TenantDomain;
use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Users\Models\User;
use App\Domain\Stores\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommerceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_reserves_stock_and_payment_commits_it_once(): void
    {
        [$tenant, $product, $branch] = $this->shop();
        app(InventoryService::class)->receive($tenant->id, $branch->id, $product->id, 1);

        $order = app(CheckoutService::class)->place($tenant, $this->payload($product, $branch, 'key-1'));
        $this->assertSame(1, $branch->fresh() && $product->fresh() ? \App\Domain\Inventory\Models\InventoryItem::query()->first()->reserved : 0);
        $this->assertSame('pending_payment', $order->status);

        app(CheckoutService::class)->capture($order->payment);
        $stock = \App\Domain\Inventory\Models\InventoryItem::query()->first();
        $this->assertSame(0, $stock->on_hand);
        $this->assertSame(0, $stock->reserved);
        $this->assertSame('paid', $order->fresh()->status);

        app(CheckoutService::class)->capture($order->payment->fresh());
        $this->assertSame(3, \App\Domain\Payments\Models\LedgerEntry::query()->count());
    }

    public function test_second_unit_cannot_oversell_and_repeat_key_does_not_double_reserve(): void
    {
        [$tenant, $product, $branch] = $this->shop();
        app(InventoryService::class)->receive($tenant->id, $branch->id, $product->id, 1);
        $checkout = app(CheckoutService::class);
        $checkout->place($tenant, $this->payload($product, $branch, 'same'));
        $again = $checkout->place($tenant, $this->payload($product, $branch, 'same'));
        $this->assertSame(1, Order::query()->count());
        $this->assertSame($again->id, Order::query()->first()->id);

        $this->expectException(\RuntimeException::class);
        $checkout->place($tenant, $this->payload($product, $branch, 'other'));
    }

    public function test_vendor_api_and_rider_accept_stay_in_scope(): void
    {
        [$tenant, $product, $branch, $seller] = $this->shop();
        app(InventoryService::class)->receive($tenant->id, $branch->id, $product->id, 2);
        $order = app(CheckoutService::class)->place($tenant, $this->payload($product, $branch, 'api-1'));
        $seller->update(['api_token' => 'seller-token']);

        $this->getJson('http://alpha.test/api/v1/catalog')->assertOk()->assertJsonFragment(['sku' => 'RICE-1']);
        $this->withToken('seller-token')->getJson('http://alpha.test/api/v1/vendor/suborders')->assertOk()->assertJsonCount(1, 'data');

        $rider = Rider::query()->create(['tenant_id' => $tenant->id, 'name' => 'Ravi', 'phone' => '999', 'api_token' => 'rider-token', 'status' => 'active']);
        $other = Rider::query()->create(['tenant_id' => $tenant->id, 'name' => 'Other', 'phone' => '111', 'api_token' => 'other-token', 'status' => 'active']);
        $assignment = DeliveryAssignment::query()->create([
            'order_suborder_id' => $order->suborders()->first()->id,
            'rider_id' => $rider->id,
            'status' => 'offered',
        ]);
        $this->withToken('other-token')->postJson('/api/v1/delivery/assignments/'.$assignment->id.'/accept')->assertNotFound();
        $this->withToken('rider-token')->postJson('/api/v1/delivery/assignments/'.$assignment->id.'/accept')->assertOk();
    }

    public function test_vendor_funded_coupon_reduces_the_commission_base(): void
    {
        [$tenant, $product, $branch] = $this->shop();
        app(InventoryService::class)->receive($tenant->id, $branch->id, $product->id, 1);
        Coupon::query()->create(['tenant_id' => $tenant->id, 'code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'funding' => 'vendor', 'active' => true]);
        $order = app(CheckoutService::class)->place($tenant, $this->payload($product, $branch, 'coupon', 'SAVE10'));
        $this->assertSame(1000, $order->discount_minor);
        $this->assertSame(9000, $order->total_minor);
        app(CheckoutService::class)->capture($order->payment);
        $this->assertSame(900, \App\Domain\Payments\Models\LedgerEntry::query()->where('account', 'platform_commission')->value('amount_minor'));
    }

    public function test_paid_suborder_advances_one_fulfilment_step_and_stays_in_the_vendor(): void
    {
        [$tenant, $product, $branch, $seller] = $this->shop();
        app(InventoryService::class)->receive($tenant->id, $branch->id, $product->id, 1);
        $order = app(CheckoutService::class)->place($tenant, $this->payload($product, $branch, 'fulfil-1'));
        $suborder = $order->suborders()->first();
        app(CheckoutService::class)->capture($order->payment);
        $this->assertSame('confirmed', $suborder->fresh()->status);

        $this->actingAs($seller)->post('/vendor/suborders/'.$suborder->id.'/fulfil')->assertRedirect();
        $this->assertSame('processing', $suborder->fresh()->status);

        $other = User::factory()->create();
        $otherVendor = Vendor::query()->create(['tenant_id' => $tenant->id, 'name' => 'Other', 'slug' => 'other', 'status' => 'active']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $other->id, 'vendor_id' => $otherVendor->id, 'role' => 'vendor']);
        $this->actingAs($other)->post('/vendor/suborders/'.$suborder->id.'/fulfil')->assertNotFound();
        $this->assertSame('processing', $suborder->fresh()->status);

        $service = app(FulfilmentService::class);
        foreach (['ready_for_dispatch', 'assigned', 'picked_up', 'out_for_delivery', 'delivered', 'completed'] as $status) {
            $service->advance($suborder->fresh());
            $this->assertSame($status, $suborder->fresh()->status);
        }
        $this->assertSame('completed', $order->fresh()->status);

        $this->expectException(\RuntimeException::class);
        $service->advance($suborder->fresh());
    }

    private function shop(): array
    {
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        TenantDomain::query()->create(['tenant_id' => $tenant->id, 'host' => 'alpha.test', 'type' => 'subdomain', 'status' => 'active']);
        $vendor = Vendor::query()->create(['tenant_id' => $tenant->id, 'name' => 'Fresh', 'slug' => 'fresh', 'status' => 'active']);
        $branch = Branch::query()->create(['tenant_id' => $tenant->id, 'vendor_id' => $vendor->id, 'name' => 'Main', 'status' => 'active']);
        $categoryId = \App\Domain\Categories\Models\Category::query()->create(['tenant_id' => $tenant->id, 'name' => 'Groceries', 'slug' => 'groceries'])->id;
        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'vendor_id' => $vendor->id,
            'category_id' => $categoryId,
            'name' => 'Rice',
            'sku' => 'RICE-1',
            'type' => 'simple',
            'status' => 'published',
            'price_minor' => 10000,
            'currency_code' => 'INR',
        ]);
        $seller = User::factory()->create();
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $seller->id, 'vendor_id' => $vendor->id, 'role' => 'vendor']);

        return [$tenant, $product, $branch, $seller];
    }

    private function payload(Product $product, Branch $branch, string $key, ?string $coupon = null): array
    {
        return [
            'product_id' => $product->id,
            'branch_id' => $branch->id,
            'qty' => 1,
            'customer_name' => 'Asha',
            'customer_email' => 'asha@example.com',
            'coupon_code' => $coupon,
            'idempotency_key' => $key,
        ];
    }
}
