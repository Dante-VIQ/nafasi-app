<?php

namespace App\Nafasi;

class PhoneNumber
{
    /** Kenyan mobile numbers in any common spelling become +2547XXXXXXXX or +2541XXXXXXXX. Anything else is null. */
    public static function normalize(?string $raw): ?string
    {
        $digits = preg_replace('/[\s\-().]/', '', (string) $raw);

        if (! preg_match('/^\+?\d+$/', $digits)) {
            return null;
        }

        $digits = ltrim($digits, '+');
        $local = match (true) {
            str_starts_with($digits, '254') && strlen($digits) === 12 => substr($digits, 3),
            str_starts_with($digits, '0') && strlen($digits) === 10 => substr($digits, 1),
            strlen($digits) === 9 => $digits,
            default => null,
        };

        return $local !== null && preg_match('/^[17]\d{8}$/', $local) ? '+254'.$local : null;
    }
}
