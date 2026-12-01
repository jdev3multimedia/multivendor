<?php

namespace App\Domain\Tax\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxTemplate extends Model
{
    protected $fillable = ['name', 'slug', 'regime', 'coverage', 'rate_percent', 'is_active'];

    protected function casts(): array
    {
        return [
            'rate_percent' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function rateLabel(): string
    {
        if ($this->rate_percent === null) {
            return '—';
        }

        $rate = rtrim(rtrim(number_format((float) $this->rate_percent, 3, '.', ''), '0'), '.');

        return $rate.'%';
    }

    public function displayName(): string
    {
        $coverage = $this->coverage === 'international' ? 'International' : ($this->coverage === 'national' ? 'National' : '');

        return trim($this->name.' '.$coverage);
    }

    public function components(): HasMany
    {
        return $this->hasMany(TaxTemplateComponent::class)->orderBy('position');
    }
}
