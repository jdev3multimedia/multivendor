<?php

namespace App\Domain\Tax\Models;

use Illuminate\Database\Eloquent\Model;

class TaxCategory extends Model
{
    protected $fillable = ['tenant_id', 'name', 'code', 'is_taxable'];

    protected function casts(): array
    {
        return ['is_taxable' => 'boolean'];
    }
}
