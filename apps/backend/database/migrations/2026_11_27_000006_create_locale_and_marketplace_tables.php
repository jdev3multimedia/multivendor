<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->char('code', 3)->primary();
            $table->string('name');
            $table->string('symbol', 8);
            $table->string('symbol_position', 8)->default('before');
            $table->unsignedTinyInteger('minor_units')->default(2);
            $table->string('rounding_mode', 24)->default('half_up');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->char('iso2', 2)->unique();
            $table->string('name');
            $table->string('phone_code', 8);
            $table->char('currency_code', 3);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('languages', function (Blueprint $table) {
            $table->string('code', 8)->primary();
            $table->string('name');
            $table->string('native_name');
            $table->string('direction', 3)->default('ltr');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tenant_countries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id', 'country_id']);
        });

        Schema::create('tenant_currencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->char('currency_code', 3);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
            $table->unique(['tenant_id', 'currency_code']);
        });

        Schema::create('tenant_languages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('language_code', 8);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->foreign('language_code')->references('code')->on('languages');
            $table->unique(['tenant_id', 'language_code']);
        });

        Schema::create('fx_rates', function (Blueprint $table) {
            $table->id();
            $table->char('base_currency', 3);
            $table->char('quote_currency', 3);
            $table->unsignedTinyInteger('rate_scale');
            $table->unsignedBigInteger('rate_units');
            $table->string('source');
            $table->timestamp('quoted_at');
            $table->timestamps();
            $table->foreign('base_currency')->references('code')->on('currencies');
            $table->foreign('quote_currency')->references('code')->on('currencies');
            $table->index(['base_currency', 'quote_currency', 'quoted_at']);
        });

        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('language_code', 8);
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->string('field');
            $table->text('value');
            $table->timestamps();
            $table->foreign('language_code')->references('code')->on('languages');
            $table->unique(['language_code', 'entity_type', 'entity_id', 'field'], 'translations_entity_field_unique');
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('open');
            $table->char('currency_code', 3);
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variation_id')->nullable()->constrained('product_variations')->nullOnDelete();
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('unit_price_minor');
            $table->char('currency_code', 3);
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_module_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedBigInteger('budget_minor')->default(0);
            $table->char('currency_code', 3);
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('campaign_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->unique(['campaign_id', 'zone_id']);
        });

        Schema::create('campaign_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->unique(['campaign_id', 'vendor_id']);
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('image_path')->nullable();
            $table->string('link')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('featured_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('featured_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('coupon_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->unique(['coupon_id', 'vendor_id']);
        });

        Schema::create('coupon_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['coupon_id', 'user_id']);
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('owner_type');
            $table->unsignedBigInteger('owner_id');
            $table->char('currency_code', 3);
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
            $table->unique(['tenant_id', 'owner_type', 'owner_id', 'currency_code'], 'wallets_owner_currency_unique');
        });

        Schema::create('wallet_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->string('direction');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('reason');
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('rate_bps');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('payee_type');
            $table->unsignedBigInteger('payee_id');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('status')->default('pending');
            $table->date('period_start');
            $table->date('period_end');
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('settlement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_id')->constrained()->cascadeOnDelete();
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('cash_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rider_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->timestamp('collected_at')->nullable();
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('notification_rules', function (Blueprint $table) {
            $table->id();
            $table->string('event');
            $table->string('audience');
            $table->string('channel');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['event', 'audience', 'channel']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('audience');
            $table->string('event');
            $table->string('title');
            $table->text('body');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained()->cascadeOnDelete();
            $table->string('channel');
            $table->string('status')->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('delivery_fee_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('base_minor')->default(0);
            $table->unsignedBigInteger('per_km_minor')->default(0);
            $table->char('currency_code', 3);
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('delivery_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_assignment_id')->constrained()->cascadeOnDelete();
            $table->string('note')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('dispatch_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_suborder_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rider_id')->constrained()->cascadeOnDelete();
            $table->string('mode');
            $table->string('status')->default('offered');
            $table->timestamps();
        });

        Schema::create('order_item_tax_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tax_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->decimal('rate_percent', 6, 3);
            $table->unsignedBigInteger('taxable_base_minor');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_suborder_id')->constrained()->cascadeOnDelete();
            $table->string('number')->unique();
            $table->string('status')->default('issued');
            $table->unsignedBigInteger('total_minor');
            $table->char('currency_code', 3);
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('number')->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('reason');
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 8)->nullable()->after('email');
            $table->char('currency_code', 3)->nullable()->after('locale');
            $table->char('country_iso2', 2)->nullable()->after('currency_code');
        });

        Schema::table('vendors', function (Blueprint $table) {
            $table->string('locale', 8)->nullable()->after('status');
            $table->char('currency_code', 3)->nullable()->after('locale');
        });

        $now = now();
        DB::table('currencies')->insert([
            ['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'symbol_position' => 'before', 'minor_units' => 2, 'rounding_mode' => 'half_up', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'symbol_position' => 'before', 'minor_units' => 2, 'rounding_mode' => 'half_up', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'AED', 'name' => 'UAE Dirham', 'symbol' => 'د.إ', 'symbol_position' => 'after', 'minor_units' => 2, 'rounding_mode' => 'half_up', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'GBP', 'name' => 'Pound Sterling', 'symbol' => '£', 'symbol_position' => 'before', 'minor_units' => 2, 'rounding_mode' => 'half_up', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('countries')->insert([
            ['iso2' => 'IN', 'name' => 'India', 'phone_code' => '91', 'currency_code' => 'INR', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['iso2' => 'US', 'name' => 'United States', 'phone_code' => '1', 'currency_code' => 'USD', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['iso2' => 'AE', 'name' => 'United Arab Emirates', 'phone_code' => '971', 'currency_code' => 'AED', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['iso2' => 'GB', 'name' => 'United Kingdom', 'phone_code' => '44', 'currency_code' => 'GBP', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('languages')->insert([
            ['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'direction' => 'ltr', 'is_default' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'hi', 'name' => 'Hindi', 'native_name' => 'हिन्दी', 'direction' => 'ltr', 'is_default' => false, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'ar', 'name' => 'Arabic', 'native_name' => 'العربية', 'direction' => 'rtl', 'is_default' => false, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('fx_rates')->insert([
            'base_currency' => 'USD',
            'quote_currency' => 'INR',
            'rate_scale' => 6,
            'rate_units' => 83000000,
            'source' => 'seed',
            'quoted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('notification_rules')->insert([
            ['event' => 'order.created', 'audience' => 'customer', 'channel' => 'in_app', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['event' => 'order.created', 'audience' => 'vendor', 'channel' => 'push', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['event' => 'payment.received', 'audience' => 'admin', 'channel' => 'email', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['event' => 'delivery.assigned', 'audience' => 'rider', 'channel' => 'push', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['event' => 'refund.processed', 'audience' => 'customer', 'channel' => 'sms', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['locale', 'currency_code']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['locale', 'currency_code', 'country_iso2']);
        });

        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('order_item_tax_lines');
        Schema::dropIfExists('dispatch_offers');
        Schema::dropIfExists('delivery_proofs');
        Schema::dropIfExists('delivery_fee_rules');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('notification_rules');
        Schema::dropIfExists('cash_collections');
        Schema::dropIfExists('settlement_lines');
        Schema::dropIfExists('settlements');
        Schema::dropIfExists('commissions');
        Schema::dropIfExists('wallet_entries');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('coupon_customers');
        Schema::dropIfExists('coupon_vendors');
        Schema::dropIfExists('featured_products');
        Schema::dropIfExists('featured_vendors');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('campaign_vendors');
        Schema::dropIfExists('campaign_zones');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('translations');
        Schema::dropIfExists('fx_rates');
        Schema::dropIfExists('tenant_languages');
        Schema::dropIfExists('tenant_currencies');
        Schema::dropIfExists('tenant_countries');
        Schema::dropIfExists('languages');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('currencies');
    }
};
