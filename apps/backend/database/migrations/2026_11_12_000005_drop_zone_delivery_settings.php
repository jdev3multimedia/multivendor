<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->dropColumn(['base_delivery_charge', 'per_km_charge', 'minimum_order_amount', 'delivery_estimate']);
        });
    }

    public function down(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->decimal('base_delivery_charge', 12, 2)->nullable();
            $table->decimal('per_km_charge', 12, 2)->nullable();
            $table->decimal('minimum_order_amount', 12, 2)->nullable();
            $table->string('delivery_estimate', 40)->nullable();
        });
    }
};
