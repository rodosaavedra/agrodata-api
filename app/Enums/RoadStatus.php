<?php

namespace App\Enums;

enum RoadStatus: string
{
    case Expedita = 'expedita';
    case Precaucion = 'precaucion';
    case Bloqueada = 'bloqueada';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
