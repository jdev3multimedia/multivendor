<?php

namespace App\Domain\Delivery\Models;

use App\Domain\Orders\Models\OrderSuborder;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryAssignment extends Model
{
    protected $fillable = ['order_suborder_id', 'rider_id', 'status'];

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Rider::class);
    }

    public function suborder(): BelongsTo
    {
        return $this->belongsTo(OrderSuborder::class, 'order_suborder_id');
    }
}
