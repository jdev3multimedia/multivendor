<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_templates', function (Blueprint $table) {
            $table->decimal('rate_percent', 6, 3)->nullable()->after('coverage');
            $table->boolean('is_active')->default(true)->after('rate_percent');
        });

        Schema::create('tax_setups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->boolean('vendor_calculation_enabled')->default(false);
            $table->string('price_mode', 16)->default('exclusive');
            $table->foreignId('order_tax_template_id')->nullable()->constrained('tax_templates')->nullOnDelete();
            $table->foreignId('prescription_tax_template_id')->nullable()->constrained('tax_templates')->nullOnDelete();
            $table->boolean('packaging_enabled')->default(false);
            $table->foreignId('packaging_tax_template_id')->nullable()->constrained('tax_templates')->nullOnDelete();
            $table->timestamps();
            $table->unique('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_setups');
        Schema::table('tax_templates', function (Blueprint $table) {
            $table->dropColumn(['rate_percent', 'is_active']);
        });
    }
};
