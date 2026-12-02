<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->string('description')->nullable()->after('name');
            $table->string('billing_cycle', 16)->default('monthly')->after('duration_days');
            $table->boolean('trial_enabled')->default(false)->after('billing_cycle');
            $table->unsignedInteger('max_vendors')->nullable()->after('trial_enabled');
            $table->unsignedInteger('max_products')->nullable()->after('max_vendors');
            $table->boolean('featured_marketplace')->default(false)->after('max_products');
            $table->boolean('priority_support')->default(false)->after('featured_marketplace');
            $table->boolean('custom_domain')->default(false)->after('priority_support');
            $table->boolean('api_access')->default(false)->after('custom_domain');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'billing_cycle',
                'trial_enabled',
                'max_vendors',
                'max_products',
                'featured_marketplace',
                'priority_support',
                'custom_domain',
                'api_access',
            ]);
        });
    }
};
