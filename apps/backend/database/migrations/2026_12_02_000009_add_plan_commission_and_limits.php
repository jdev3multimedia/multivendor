<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->string('pricing_type', 16)->default('fixed')->after('price_minor');
            $table->unsignedInteger('commission_percent')->nullable()->after('pricing_type');
            $table->unsignedInteger('max_orders')->nullable()->after('max_products');
            $table->unsignedInteger('max_items')->nullable()->after('max_orders');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn(['pricing_type', 'commission_percent', 'max_orders', 'max_items']);
        });
    }
};
