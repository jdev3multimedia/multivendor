<?php

namespace App\Domain\Delivery\Models;

use Illuminate\Database\Eloquent\Model;

class Rider extends Model
{
    protected $fillable = ['tenant_id', 'vendor_id', 'name', 'phone', 'status', 'api_token'];
}
