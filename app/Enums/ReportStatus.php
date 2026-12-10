<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Active = 'active';
    case Review = 'review';
    case Rejected = 'rejected';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
