<?php

namespace App\Domain\Tax\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxTemplateComponent extends Model
{
    protected $fillable = ['tax_template_id', 'name', 'position'];

    public function template(): BelongsTo
    {
        return $this->belongsTo(TaxTemplate::class, 'tax_template_id');
    }
}
