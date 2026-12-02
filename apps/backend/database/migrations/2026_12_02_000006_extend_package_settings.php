<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_settings', function (Blueprint $table) {
            $table->boolean('reminder_enabled')->default(true);
            $table->boolean('remind_7')->default(true);
            $table->boolean('remind_3')->default(true);
            $table->boolean('remind_1')->default(false);
            $table->boolean('auto_renew')->default(false);
            $table->boolean('renewal_reminder_enabled')->default(true);
            $table->unsignedInteger('renewal_reminder_days')->default(7);
            $table->boolean('cancellation_allowed')->default(true);
            $table->string('cancellation_policy', 500)->nullable();
            $table->boolean('grace_enabled')->default(false);
            $table->unsignedInteger('grace_days')->default(3);
            $table->boolean('allow_upgrade')->default(false);
            $table->boolean('allow_downgrade')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('subscription_settings', function (Blueprint $table) {
            $table->dropColumn([
                'reminder_enabled',
                'remind_7',
                'remind_3',
                'remind_1',
                'auto_renew',
                'renewal_reminder_enabled',
                'renewal_reminder_days',
                'cancellation_allowed',
                'cancellation_policy',
                'grace_enabled',
                'grace_days',
                'allow_upgrade',
                'allow_downgrade',
            ]);
        });
    }
};
