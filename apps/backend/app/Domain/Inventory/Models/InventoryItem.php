<?php

namespace App\Domain\Inventory\Models;

use App\Domain\Products\Models\Product;
use App\Domain\Stores\Models\Branch;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = ['tenant_id', 'branch_id', 'product_id', 'on_hand', 'reserved', 'safety_stock'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
