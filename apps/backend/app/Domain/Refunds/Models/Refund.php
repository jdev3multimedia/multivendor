<?php

namespace App\Domain\Refunds\Models;

use App\Domain\Orders\Models\Order;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $fillable = ['tenant_id', 'order_id', 'amount_minor', 'currency_code', 'reason', 'status'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
