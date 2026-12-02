<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_tax_setups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_module_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tax_template_id')->nullable()->constrained('tax_templates')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'business_module_id'], 'module_tax_setups_tenant_module_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_tax_setups');
    }
};
