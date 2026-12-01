<?php

namespace App\Domain\Tax\Models;

use Illuminate\Database\Eloquent\Model;

class TaxRate extends Model
{
    protected $fillable = ['tax_template_id', 'country_id', 'rate_percent', 'effective_from', 'effective_to'];

    protected function casts(): array
    {
        return [
            'rate_percent' => 'decimal:3',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }
}
