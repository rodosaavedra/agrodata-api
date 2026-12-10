<?php

namespace App\Support;

class Phone
{
    /** Devuelve +591XXXXXXXX (móvil boliviano) o null si no es válido. */
    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);

        if (strlen($digits) === 8) {
            $digits = '591'.$digits;
        }

        return preg_match('/^591[67]\d{7}$/', $digits) ? '+'.$digits : null;
    }
}
