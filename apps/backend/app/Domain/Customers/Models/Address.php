<?php

namespace App\Domain\Customers\Models;

use App\Domain\Users\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = ['tenant_id', 'user_id', 'label', 'line', 'city', 'zone_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
