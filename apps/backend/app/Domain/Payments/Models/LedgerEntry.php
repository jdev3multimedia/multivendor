<?php

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Model;

class LedgerEntry extends Model
{
    public $timestamps = false;

    protected $fillable = ['tenant_id', 'payment_id', 'account', 'direction', 'amount_minor', 'currency_code', 'created_at'];
}
