<?php

namespace App\Domain\Inventory\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    public $timestamps = false;

    protected $fillable = ['tenant_id', 'inventory_item_id', 'type', 'qty', 'reason', 'created_at'];
}
