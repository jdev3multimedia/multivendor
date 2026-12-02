<?php

namespace App\Domain\Tax\Models;

use App\Domain\Modules\Models\BusinessModule;
use App\Domain\Tenants\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModuleTaxSetup extends Model
{
    protected $fillable = [
        'tenant_id',
        'business_module_id',
        'tax_template_id',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(BusinessModule::class, 'business_module_id');
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(TaxTemplate::class, 'tax_template_id');
    }
}
