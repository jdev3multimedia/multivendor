<?php

namespace App\Domain\Modules\Models;

use Illuminate\Database\Eloquent\Model;

class ModuleType extends Model
{
    protected $fillable = [
        'key',
        'name',
        'description',
        'icon',
        'compliance_blocked',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'compliance_blocked' => 'boolean',
        ];
    }

    public static function blocksCompliance(string $key): bool
    {
        return (bool) static::query()->where('key', $key)->value('compliance_blocked');
    }
}
