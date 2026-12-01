<?php

namespace App\Domain\Zones\Models;

use App\Domain\Tenants\Models\Tenant;
use App\Domain\Modules\Models\BusinessModule;
use App\Domain\Stores\Models\Vendor;
use App\Domain\Delivery\Models\Rider;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Zone extends Model
{
    public const COLORS = ['#202223', '#2458b5', '#3d4f73', '#5c6ac4', '#8a6116', '#1f9d55', '#6d7175'];

    protected $fillable = [
        'tenant_id',
        'name',
        'display_name',
        'color',
        'description',
        'status',
        'is_default',
        'postal_codes',
        'geometry',
        'area_m2',
        'distance_m',
    ];

    protected $casts = [
        'geometry' => 'array',
        'area_m2' => 'decimal:2',
        'distance_m' => 'decimal:2',
        'is_default' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(BusinessModule::class, 'module_zone')->withTimestamps();
    }

    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'vendor_zone')->withTimestamps();
    }

    public function riders(): BelongsToMany
    {
        return $this->belongsToMany(Rider::class, 'rider_zone')->withTimestamps();
    }
}
