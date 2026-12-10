<?php

namespace App\Enums;

enum ValidationType: string
{
    case Confirm = 'confirm';
    case Similar = 'similar';
    case Disagree = 'disagree';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
