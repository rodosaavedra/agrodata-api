<?php

namespace App\Enums;

enum PriceType: string
{
    case Compra = 'compra';
    case Venta = 'venta';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
