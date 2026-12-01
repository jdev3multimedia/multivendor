<?php

namespace App\Domain\Products\Models;

use App\Domain\Categories\Models\Category;
use App\Domain\Stores\Models\Vendor;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    public const TYPES = ['simple', 'variable', 'digital', 'food', 'service', 'bundle'];

    protected $fillable = [
        'tenant_id',
        'vendor_id',
        'category_id',
        'tax_category_id',
        'name',
        'sku',
        'type',
        'status',
        'price_minor',
        'currency_code',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
