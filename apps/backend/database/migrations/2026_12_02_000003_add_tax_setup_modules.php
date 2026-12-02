<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_setups', function (Blueprint $table) {
            $table->string('order_tax_type', 16)->default('order_wise');
            $table->string('prescription_tax_type', 16)->default('order_wise');
            $table->foreignId('parcel_tax_template_id')->nullable()->constrained('tax_templates')->nullOnDelete();
            $table->string('parcel_tax_type', 16)->default('order_wise');
            $table->boolean('parcel_packaging_enabled')->default(false);
            $table->foreignId('parcel_packaging_tax_template_id')->nullable()->constrained('tax_templates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tax_setups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parcel_tax_template_id');
            $table->dropConstrainedForeignId('parcel_packaging_tax_template_id');
            $table->dropColumn(['order_tax_type', 'prescription_tax_type', 'parcel_tax_type', 'parcel_packaging_enabled']);
        });
    }
};
