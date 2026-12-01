<?php

namespace App\Support;

/**
 * Exact money helpers. Amounts move between decimal strings (DB/API) and
 * integer minor units (kobo) — floats are never used for money.
 */
final class Money
{
    public static function toMinor(string|int|float|null $amount): int
    {
        $str = trim((string) ($amount ?? '0'));
        $negative = str_starts_with($str, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($str, '-'), 2), 2, '0');
        $minor = ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return $negative ? -$minor : $minor;
    }

    public static function fromMinor(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';
        $minor = abs($minor);

        return $sign.intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
