<?php

namespace App\Enums;

enum UserPlan: string
{
    case Free = 'free';
    case Premium = 'premium';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
