<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->string('icon', 20)->nullable()->after('color');
            $table->decimal('base_delivery_charge', 12, 2)->nullable()->after('description');
            $table->decimal('per_km_charge', 12, 2)->nullable()->after('base_delivery_charge');
            $table->decimal('minimum_order_amount', 12, 2)->nullable()->after('per_km_charge');
            $table->string('delivery_estimate', 40)->nullable()->after('minimum_order_amount');
        });
    }

    public function down(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->dropColumn(['icon', 'base_delivery_charge', 'per_km_charge', 'minimum_order_amount', 'delivery_estimate']);
        });
    }
};
