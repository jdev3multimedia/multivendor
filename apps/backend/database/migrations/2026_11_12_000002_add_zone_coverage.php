<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->string('display_name')->nullable()->after('name');
            $table->json('geometry')->nullable()->after('postal_codes');
            $table->decimal('area_m2', 14, 2)->nullable()->after('geometry');
            $table->decimal('distance_m', 14, 2)->nullable()->after('area_m2');
        });

        Schema::create('module_zone', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_module_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['zone_id', 'business_module_id']);
        });

        Schema::create('vendor_zone', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['zone_id', 'vendor_id']);
        });

        Schema::create('rider_zone', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rider_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['zone_id', 'rider_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rider_zone');
        Schema::dropIfExists('vendor_zone');
        Schema::dropIfExists('module_zone');
        Schema::table('zones', function (Blueprint $table) {
            $table->dropColumn(['display_name', 'geometry', 'area_m2', 'distance_m']);
        });
    }
};
