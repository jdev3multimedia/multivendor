<?php

namespace App\Domain\Stores\Models;

use App\Domain\Orders\Models\OrderSuborder;
use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Zones\Models\Zone;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'status',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function suborders(): HasMany
    {
        return $this->hasMany(OrderSuborder::class);
    }

    public function zones(): BelongsToMany
    {
        return $this->belongsToMany(Zone::class, 'vendor_zone')->withTimestamps();
    }
}
