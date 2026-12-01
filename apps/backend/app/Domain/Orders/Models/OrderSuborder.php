<?php

namespace App\Domain\Orders\Models;

use App\Domain\Stores\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderSuborder extends Model
{
    protected $fillable = ['order_id', 'tenant_id', 'vendor_id', 'branch_id', 'status', 'total_minor'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
