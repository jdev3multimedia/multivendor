<?php

namespace App\Domain\Settings;

use App\Domain\Settings\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class ThirdPartyConfig
{
    /**
     * @return array<string, string>
     */
    public static function get(string $tab): array
    {
        $row = Setting::query()
            ->where('scope_type', 'platform')
            ->where('scope_id', 0)
            ->where('key', 'third_party.'.$tab)
            ->first();

        if ($row !== null) {
            return self::decode($row->value);
        }

        $legacy = session('third_party.'.$tab, []);
        $clean = is_array($legacy) ? self::clean($legacy) : [];
        if ($clean !== []) {
            self::store($tab, $clean);
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function put(string $tab, array $values): void
    {
        self::store($tab, array_merge(self::get($tab), self::clean($values)));
    }

    /**
     * @param  array<string, string>  $values
     */
    private static function store(string $tab, array $values): void
    {
        Setting::query()->updateOrCreate(
            ['scope_type' => 'platform', 'scope_id' => 0, 'key' => 'third_party.'.$tab],
            ['value' => ['ciphertext' => Crypt::encryptString(json_encode($values, JSON_THROW_ON_ERROR))]],
        );
        session()->forget('third_party.'.$tab);
    }

    /**
     * @param  array<mixed, mixed>  $values
     * @return array<string, string>
     */
    private static function clean(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $value) {
            if (! is_string($key) || preg_match('/^[A-Za-z0-9_]{1,64}$/', $key) !== 1) {
                continue;
            }
            if (! is_scalar($value)) {
                continue;
            }
            $clean[$key] = mb_substr(trim((string) $value), 0, 4000);
        }

        return $clean;
    }

    /**
     * @return array<string, string>
     */
    private static function decode(mixed $value): array
    {
        $cipher = is_array($value) ? ($value['ciphertext'] ?? null) : null;
        if (! is_string($cipher) || $cipher === '') {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString($cipher), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return [];
        }

        return is_array($decoded) ? self::clean($decoded) : [];
    }
}
