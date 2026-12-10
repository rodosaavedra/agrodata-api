<?php

namespace App\Enums;

enum ParticipantType: string
{
    case Productor = 'productor';
    case Comprador = 'comprador';
    case Acopiador = 'acopiador';
    case Agroindustria = 'agroindustria';
    case Frigorifico = 'frigorifico';
    case Transportista = 'transportista';
    case Veterinaria = 'veterinaria';
    case Proveedor = 'proveedor';
    case Tecnico = 'tecnico';
    case Otro = 'otro';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
