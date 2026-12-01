<?php

namespace App\Domain\Settings\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['scope_type', 'scope_id', 'key', 'value', 'is_locked'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
            'is_locked' => 'boolean',
        ];
    }

    /**
     * @param  array<string, mixed>  $default
     * @return array<string, mixed>
     */
    public static function tenantValue(int $tenantId, string $key, array $default = []): array
    {
        $row = static::query()
            ->where('scope_type', 'tenant')
            ->where('scope_id', $tenantId)
            ->where('key', $key)
            ->first();

        return array_merge($default, is_array($row?->value) ? $row->value : []);
    }
}
