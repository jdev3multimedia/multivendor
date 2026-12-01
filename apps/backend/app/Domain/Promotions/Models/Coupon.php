<?php

namespace App\Domain\Promotions\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['tenant_id', 'code', 'type', 'value', 'funding', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
