<?php

namespace App\Domain\Payments\Models;

use App\Domain\Stores\Models\Vendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'tenant_id',
        'vendor_id',
        'order_suborder_id',
        'number',
        'status',
        'total_minor',
        'currency_code',
        'issued_at',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
