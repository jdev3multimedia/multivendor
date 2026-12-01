<?php

namespace App\Domain\Tenants\Models;

use App\Domain\Stores\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'status',
        'contact_email',
        'phone',
        'country',
        'address',
        'timezone',
        'currency_code',
        'maintenance',
        'logo_path',
        'favicon_path',
    ];

    protected function casts(): array
    {
        return [
            'maintenance' => 'boolean',
        ];
    }

    public function domains(): HasMany
    {
        return $this->hasMany(TenantDomain::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class);
    }

    public function vendors(): HasMany
    {
        return $this->hasMany(Vendor::class);
    }

    public static function defaultForAdmin(): ?self
    {
        return static::query()->where('status', 'active')->orderBy('name')->first();
    }
}
