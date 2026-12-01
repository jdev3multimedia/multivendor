<?php

namespace App\Domain\Modules\Models;

use App\Domain\Stores\Models\Vendor;
use App\Domain\Zones\Models\Zone;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BusinessModule extends Model
{
    protected $fillable = [
        'key',
        'name',
        'description',
        'type',
        'icon_path',
        'thumbnail_path',
        'settings',
        'compliance_blocked',
    ];

    protected function casts(): array
    {
        return [
            'compliance_blocked' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function zones(): BelongsToMany
    {
        return $this->belongsToMany(Zone::class, 'module_zone')->withTimestamps();
    }

    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'module_vendor')->withTimestamps();
    }
}
