<?php

namespace App\Domain\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionSetting extends Model
{
    protected $fillable = [
        'trial_enabled',
        'trial_days',
        'warning_days',
        'warning_message',
        'return_after_percent',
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
    ];

    protected function casts(): array
    {
        return [
            'trial_enabled' => 'boolean',
            'reminder_enabled' => 'boolean',
            'remind_7' => 'boolean',
            'remind_3' => 'boolean',
            'remind_1' => 'boolean',
            'auto_renew' => 'boolean',
            'renewal_reminder_enabled' => 'boolean',
            'cancellation_allowed' => 'boolean',
            'grace_enabled' => 'boolean',
            'allow_upgrade' => 'boolean',
            'allow_downgrade' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'warning_message' => 'Your subscription is ending soon. Please renew to continue access.',
        ]);
    }
}
