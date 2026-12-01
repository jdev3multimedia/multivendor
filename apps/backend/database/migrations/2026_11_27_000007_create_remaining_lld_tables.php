<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->boolean('is_taxable')->default(true);
            $table->timestamps();
        });

        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('rate_percent', 6, 3);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();
        });

        Schema::create('vendor_tax_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->string('tax_identifier');
            $table->foreignId('tax_template_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique('vendor_id');
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('unit_amount_minor');
            $table->unsignedBigInteger('line_total_minor');
            $table->char('currency_code', 3);
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('scope');
            $table->string('prefix', 20);
            $table->string('financial_year', 9);
            $table->unsignedInteger('next_number')->default(1);
            $table->timestamps();
            $table->unique(['tenant_id', 'scope', 'prefix', 'financial_year'], 'document_sequences_scope_unique');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('scope_type');
            $table->unsignedBigInteger('scope_id')->default(0);
            $table->string('key');
            $table->json('value')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
            $table->unique(['scope_type', 'scope_id', 'key']);
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->string('note')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('rider_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rider_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('plate')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('status')->default('open');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payment_gateway_currencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_gateway_id')->constrained()->cascadeOnDelete();
            $table->char('currency_code', 3);
            $table->timestamps();
            $table->foreign('currency_code')->references('code')->on('currencies');
            $table->unique(['payment_gateway_id', 'currency_code'], 'gateway_currency_unique');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('tax_category_id')->nullable()->after('category_id')->constrained('tax_categories')->nullOnDelete();
        });

        Schema::table('addresses', function (Blueprint $table) {
            $table->foreignId('zone_id')->nullable()->after('city')->constrained()->nullOnDelete();
        });

        $now = now();
        DB::table('payment_gateways')->insert([
            ['code' => 'cod', 'name' => 'Cash on delivery', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'razorpay', 'name' => 'Razorpay', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'stripe', 'name' => 'Stripe', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $gateways = DB::table('payment_gateways')->pluck('id', 'code');
        DB::table('payment_gateway_currencies')->insert([
            ['payment_gateway_id' => $gateways['cod'], 'currency_code' => 'INR', 'created_at' => $now, 'updated_at' => $now],
            ['payment_gateway_id' => $gateways['razorpay'], 'currency_code' => 'INR', 'created_at' => $now, 'updated_at' => $now],
            ['payment_gateway_id' => $gateways['stripe'], 'currency_code' => 'USD', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zone_id');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tax_category_id');
        });
        Schema::dropIfExists('payment_gateway_currencies');
        Schema::dropIfExists('payment_gateways');
        Schema::dropIfExists('reconciliations');
        Schema::dropIfExists('rider_vehicles');
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('vendor_tax_profiles');
        Schema::dropIfExists('tax_rates');
        Schema::dropIfExists('tax_categories');
    }
};
