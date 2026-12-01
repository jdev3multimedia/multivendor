<?php

namespace App\Domain\Tax\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxSetup extends Model
{
    protected $fillable = [
        'tenant_id',
        'vendor_calculation_enabled',
        'price_mode',
        'order_tax_template_id',
        'prescription_tax_template_id',
        'packaging_enabled',
        'packaging_tax_template_id',
    ];

    protected function casts(): array
    {
        return [
            'vendor_calculation_enabled' => 'boolean',
            'packaging_enabled' => 'boolean',
        ];
    }

    public function orderTax(): BelongsTo
    {
        return $this->belongsTo(TaxTemplate::class, 'order_tax_template_id');
    }

    public function prescriptionTax(): BelongsTo
    {
        return $this->belongsTo(TaxTemplate::class, 'prescription_tax_template_id');
    }

    public function packagingTax(): BelongsTo
    {
        return $this->belongsTo(TaxTemplate::class, 'packaging_tax_template_id');
    }
}
