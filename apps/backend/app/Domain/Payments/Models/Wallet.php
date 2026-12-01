<?php

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = ['tenant_id', 'owner_type', 'owner_id', 'currency_code'];

    public function entries(): HasMany
    {
        return $this->hasMany(WalletEntry::class);
    }
}
