<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_templates', function (Blueprint $table) {
            $table->string('regime', 16)->nullable()->after('slug');
            $table->string('coverage', 16)->nullable()->after('regime');
            $table->unique(['regime', 'coverage']);
        });
    }

    public function down(): void
    {
        Schema::table('tax_templates', function (Blueprint $table) {
            $table->dropUnique(['regime', 'coverage']);
            $table->dropColumn(['regime', 'coverage']);
        });
    }
};
