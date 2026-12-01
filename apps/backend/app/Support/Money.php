<?php

namespace App\Support;

class Money
{
    public static function toMinor(string $amount): int
    {
        $amount = trim($amount);
        if (! preg_match('/^\d+(\.\d{1,2})?$/', $amount)) {
            throw new \InvalidArgumentException('Enter a price like 10.00');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');
        $fraction = str_pad(substr($fraction, 0, 2), 2, '0');

        return ((int) $whole * 100) + (int) $fraction;
    }

    public static function format(int $minor, string $currency): string
    {
        return $currency.' '.number_format($minor / 100, 2, '.', '');
    }
}
