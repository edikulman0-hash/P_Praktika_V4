<?php

namespace App\Support;

final class PhoneNormalizer
{
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (strlen($digits) === 11 && ($digits[0] === '7' || $digits[0] === '8')) {
            return '+7'.substr($digits, 1);
        }

        if (strlen($digits) === 10 && $digits[0] === '7') {
            return '+7'.$digits;
        }

        return trim($raw);
    }
}
