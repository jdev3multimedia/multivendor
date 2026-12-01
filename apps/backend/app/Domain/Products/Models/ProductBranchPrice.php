<?php

namespace App\Domain\Products\Models;

use Illuminate\Database\Eloquent\Model;

class ProductBranchPrice extends Model
{
    protected $fillable = [
        'product_id',
        'branch_id',
        'price_minor',
        'currency_code',
    ];
}
