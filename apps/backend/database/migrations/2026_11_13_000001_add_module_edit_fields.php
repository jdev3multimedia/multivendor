<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_modules', function (Blueprint $table) {
            $table->string('description', 200)->nullable()->after('name');
            $table->string('type', 20)->default('on_demand')->after('description');
            $table->string('icon_path')->nullable()->after('type');
            $table->string('thumbnail_path')->nullable()->after('icon_path');
            $table->json('settings')->nullable()->after('thumbnail_path');
        });

        Schema::table('tenant_modules', function (Blueprint $table) {
            $table->boolean('visible')->default(true)->after('enabled');
        });

        Schema::create('module_vendor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_module_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['business_module_id', 'vendor_id']);
        });

        DB::table('business_modules')->where('key', 'ecommerce')->update(['type' => 'marketplace']);
    }

    public function down(): void
    {
        Schema::dropIfExists('module_vendor');
        Schema::table('tenant_modules', function (Blueprint $table) {
            $table->dropColumn('visible');
        });
        Schema::table('business_modules', function (Blueprint $table) {
            $table->dropColumn(['description', 'type', 'icon_path', 'thumbnail_path', 'settings']);
        });
    }
};
