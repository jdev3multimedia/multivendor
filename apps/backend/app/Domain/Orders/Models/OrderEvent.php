<?php

namespace App\Domain\Orders\Models;

use Illuminate\Database\Eloquent\Model;

class OrderEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_id', 'status', 'note', 'actor_user_id', 'created_at'];
}
