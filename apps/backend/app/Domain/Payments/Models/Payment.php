<?php

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['tenant_id', 'order_id', 'method', 'status', 'amount_minor', 'currency_code'];
}
