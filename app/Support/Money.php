<?php

namespace App\Support;

class Money
{
    /** "500", "500.5" or "500.50" taka to paisa, without floats. */
    public static function toPaisa(string|int $taka): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $taka, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    public static function format(int $paisa): string
    {
        $sign = $paisa < 0 ? '-' : '';
        $paisa = abs($paisa);

        return $sign.'৳'.number_format(intdiv($paisa, 100)).($paisa % 100 ? sprintf('.%02d', $paisa % 100) : '');
    }

    public const RULE = ['required', 'regex:/\A\d{1,8}(\.\d{1,2})?\z/'];
}
