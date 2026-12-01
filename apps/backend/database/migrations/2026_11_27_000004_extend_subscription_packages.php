<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->unsignedInteger('duration_days')->default(30)->after('currency_code');
            $table->boolean('is_active')->default(true)->after('duration_days');
        });

        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            $table->timestamp('ends_at')->nullable()->after('status');
            $table->boolean('is_trial')->default(false)->after('ends_at');
            $table->timestamp('cancelled_at')->nullable()->after('is_trial');
        });

        Schema::create('subscription_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('trial_enabled')->default(false);
            $table->unsignedInteger('trial_days')->default(90);
            $table->unsignedInteger('warning_days')->default(14);
            $table->string('warning_message')->default('Your subscription is ending soon. Please renew to continue access.');
            $table->unsignedTinyInteger('return_after_percent')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_settings');
        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['ends_at', 'is_trial', 'cancelled_at']);
        });
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn(['duration_days', 'is_active']);
        });
    }
};
