<?php

namespace App\Support;

class Confidence
{
    public static function label(int $score): string
    {
        return match (true) {
            $score >= 90 => 'muy_alta',
            $score >= 75 => 'alta',
            $score >= 50 => 'moderada',
            default => 'limitada',
        };
    }
}
