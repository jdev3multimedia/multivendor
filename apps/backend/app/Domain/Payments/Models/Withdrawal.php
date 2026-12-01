<?php

namespace App\Domain\Payments\Models;

use App\Domain\Stores\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    protected $fillable = ['tenant_id', 'vendor_id', 'amount_minor', 'currency_code', 'status'];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
