<?php

namespace App\Domain\Orders\Models;

use App\Domain\Payments\Models\Payment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'tenant_id', 'number', 'status', 'currency_code', 'merchandise_minor', 'discount_minor', 'discount_funding', 'total_minor', 'customer_name', 'customer_email', 'idempotency_key',
    ];

    public function suborders(): HasMany
    {
        return $this->hasMany(OrderSuborder::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
