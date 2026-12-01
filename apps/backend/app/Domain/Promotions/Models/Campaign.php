<?php

namespace App\Domain\Promotions\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $fillable = [
        'tenant_id',
        'business_module_id',
        'name',
        'starts_at',
        'ends_at',
        'budget_minor',
        'currency_code',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }
}
