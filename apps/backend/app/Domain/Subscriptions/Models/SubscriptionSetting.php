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
    ];

    protected function casts(): array
    {
        return [
            'trial_enabled' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'warning_message' => 'Your subscription is ending soon. Please renew to continue access.',
        ]);
    }
}
