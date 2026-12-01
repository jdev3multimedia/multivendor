<?php

namespace App\Domain\Locale\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['code', 'name', 'symbol', 'symbol_position', 'minor_units', 'rounding_mode', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
