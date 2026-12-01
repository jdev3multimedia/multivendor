<?php

namespace App\Panels;

class PhoneSettings
{
    /**
     * National number length, excluding the country code.
     * A leading domestic 0 is not counted.
     *
     * @return array<string, array{code: string, min: int, max: int}>
     */
    public static function rules(): array
    {
        return [
            'US' => ['code' => '1', 'min' => 10, 'max' => 10],
            'CN' => ['code' => '86', 'min' => 11, 'max' => 11],
            'GB' => ['code' => '44', 'min' => 10, 'max' => 10],
            'IN' => ['code' => '91', 'min' => 10, 'max' => 10],
            'MX' => ['code' => '52', 'min' => 10, 'max' => 10],
            'CA' => ['code' => '1', 'min' => 10, 'max' => 10],
            'AU' => ['code' => '61', 'min' => 9, 'max' => 9],
            'DE' => ['code' => '49', 'min' => 10, 'max' => 11],
            'JP' => ['code' => '81', 'min' => 9, 'max' => 10],
            'SA' => ['code' => '966', 'min' => 9, 'max' => 9],
        ];
    }

    /**
     * @return array{code: string, min: int, max: int}
     */
    public static function rule(string $country): array
    {
        return self::rules()[$country] ?? self::rules()['IN'];
    }

    public static function lengthLabel(string $country): string
    {
        $rule = self::rule($country);

        return $rule['min'] === $rule['max']
            ? (string) $rule['min']
            : $rule['min'].'–'.$rule['max'];
    }

    public static function findCountry(string $stored): string
    {
        $stored = ltrim($stored, '+');
        $matches = [];
        foreach (self::rules() as $country => $rule) {
            if (str_starts_with($stored, $rule['code'])) {
                $matches[$country] = strlen($rule['code']);
            }
        }
        if ($matches === []) {
            return 'IN';
        }
        arsort($matches);
        $longest = reset($matches);
        foreach ($matches as $country => $length) {
            if ($length === $longest) {
                return $country;
            }
        }

        return 'IN';
    }
}
