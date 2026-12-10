<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Unit;

class ConversionService
{
    /** Convierte un precio a la unidad estándar del producto. Null si no es convertible. */
    public function toStandard(Product $product, Unit $unit, float $price): ?float
    {
        $standard = $product->standardUnit;

        if ($unit->id === $standard->id) {
            return round($price, 2);
        }

        if (! $unit->kg_equivalent || ! $standard->kg_equivalent) {
            return null;
        }

        // precio por unidad estándar = precio × (kg estándar / kg de la unidad)
        return round($price * ($standard->kg_equivalent / $unit->kg_equivalent), 2);
    }
}
