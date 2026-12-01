<?php

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Model;

class Settlement extends Model
{
    protected $fillable = [
        'tenant_id',
        'payee_type',
        'payee_id',
        'amount_minor',
        'currency_code',
        'status',
        'period_start',
        'period_end',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
        ];
    }
}
