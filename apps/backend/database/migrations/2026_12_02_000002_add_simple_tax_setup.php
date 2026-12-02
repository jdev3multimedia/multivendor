<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_setups', function (Blueprint $table) {
            $table->string('apply_using', 16)->default('category')->after('price_mode');
            $table->string('custom_rate_kind', 16)->default('percentage')->after('apply_using');
            $table->decimal('custom_rate_percent', 6, 3)->nullable()->after('custom_rate_kind');
            $table->unsignedBigInteger('custom_amount_minor')->nullable()->after('custom_rate_percent');
        });
    }

    public function down(): void
    {
        Schema::table('tax_setups', function (Blueprint $table) {
            $table->dropColumn(['apply_using', 'custom_rate_kind', 'custom_rate_percent', 'custom_amount_minor']);
        });
    }
};
