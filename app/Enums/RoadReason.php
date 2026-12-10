<?php

namespace App\Enums;

enum RoadReason: string
{
    case Normal = 'normal';
    case Lluvia = 'lluvia';
    case Derrumbe = 'derrumbe';
    case Bloqueo = 'bloqueo';
    case Mantenimiento = 'mantenimiento';
    case Inundacion = 'inundacion';
    case Otro = 'otro';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
