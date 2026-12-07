<?php

namespace App\Support;

final class IcMasker
{
    public static function mask(?string $ic): string
    {
        $digits = preg_replace('/\D+/', '', (string) $ic);

        if ($digits === null || $digits === '') {
            return '—';
        }

        if (strlen($digits) === 12) {
            return '******-**-'.substr($digits, -4);
        }

        if (strlen($digits) >= 4) {
            return str_repeat('*', strlen($digits) - 4).substr($digits, -4);
        }

        return '****';
    }
}
