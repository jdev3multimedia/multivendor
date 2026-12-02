<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_templates', function (Blueprint $table) {
            $table->string('rate_kind', 16)->default('percentage')->after('rate_percent');
            $table->string('price_mode', 16)->default('exclusive')->after('rate_kind');
            $table->unsignedBigInteger('amount_minor')->nullable()->after('price_mode');
            $table->char('currency_code', 3)->nullable()->after('amount_minor');
        });
    }

    public function down(): void
    {
        Schema::table('tax_templates', function (Blueprint $table) {
            $table->dropColumn(['rate_kind', 'price_mode', 'amount_minor', 'currency_code']);
        });
    }
};
