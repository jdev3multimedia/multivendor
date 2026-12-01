<?php

namespace App\Domain\Subscriptions\Models;

use App\Domain\Tenants\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSubscription extends Model
{
    protected $fillable = ['tenant_id', 'subscription_plan_id', 'status', 'ends_at', 'is_trial', 'cancelled_at'];

    protected function casts(): array
    {
        return [
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_trial' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
