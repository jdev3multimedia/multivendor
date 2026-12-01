<?php

namespace App\Domain\Orders\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_suborder_id', 'product_id', 'sku', 'qty', 'unit_price_minor', 'line_total_minor'];
}
