<?php

namespace App\Domain\Products\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariation extends Model
{
    protected $fillable = ['tenant_id', 'product_id', 'name', 'sku', 'price_minor', 'currency_code'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
