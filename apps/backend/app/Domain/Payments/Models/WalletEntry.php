<?php

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Model;

class WalletEntry extends Model
{
    public $timestamps = false;

    protected $fillable = ['wallet_id', 'direction', 'amount_minor', 'currency_code', 'reason', 'created_at'];
}
