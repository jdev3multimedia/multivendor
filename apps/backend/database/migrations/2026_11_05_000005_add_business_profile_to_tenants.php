<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('contact_email')->nullable()->after('status');
            $table->string('phone')->nullable()->after('contact_email');
            $table->string('country')->nullable()->after('phone');
            $table->text('address')->nullable()->after('country');
            $table->string('timezone')->default('Asia/Kolkata')->after('address');
            $table->string('currency_code', 3)->default('INR')->after('timezone');
            $table->boolean('maintenance')->default(false)->after('currency_code');
            $table->string('logo_path')->nullable()->after('maintenance');
            $table->string('favicon_path')->nullable()->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'contact_email',
                'phone',
                'country',
                'address',
                'timezone',
                'currency_code',
                'maintenance',
                'logo_path',
                'favicon_path',
            ]);
        });
    }
};
