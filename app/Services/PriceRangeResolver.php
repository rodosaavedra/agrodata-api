<?php

namespace App\Services;

use App\Models\PriceRange;
use App\Models\Product;
use Carbon\CarbonInterface;

/**
 * Único lugar donde se decide qué rango de precios aplica y si un precio es válido.
 * $priceType: 'venta' | 'compra'. Los precios están en la unidad estándar del producto.
 */
class PriceRangeResolver
{
    /** @return array{min: float, max: float, source: string, range_id: int|null, valid_from: ?string, valid_to: ?string} */
    public function resolve(Product $product, string $priceType, ?int $departmentId = null, CarbonInterface|string|null $date = null): array
    {
        $date = $date ? \Illuminate\Support\Carbon::parse($date)->toDateString() : now()->toDateString();
        [$minCol, $maxCol] = $priceType === 'compra' ? ['purchase_min', 'purchase_max'] : ['sale_min', 'sale_max'];

        $candidates = PriceRange::query()
            ->where('product_id', $product->id)
            ->where('is_active', true)
            ->whereDate('valid_from', '<=', $date)
            ->whereDate('valid_to', '>=', $date)
            ->where(function ($q) use ($departmentId) {
                $q->whereNull('department_id');
                if ($departmentId) {
                    $q->orWhere('department_id', $departmentId);
                }
            })
            ->whereNotNull($minCol)->whereNotNull($maxCol)
            ->orderByRaw('department_id IS NULL') // primero el del departamento, luego el nacional
            ->orderByDesc('id')
            ->get();

        if ($range = $candidates->first()) {
            return [
                'min' => (float) $range->{$minCol},
                'max' => (float) $range->{$maxCol},
                'source' => $range->department_id ? 'range_department' : 'range_national',
                'range_id' => $range->id,
                'valid_from' => $range->valid_from->toDateString(),
                'valid_to' => $range->valid_to->toDateString(),
            ];
        }

        // Sin rango vigente: se usa el rango base del producto (comportamiento actual)
        return [
            'min' => (float) $product->min_price,
            'max' => (float) $product->max_price,
            'source' => 'product_default',
            'range_id' => null,
            'valid_from' => null,
            'valid_to' => null,
        ];
    }

    /** @return array{ok: bool, action: string, reason: ?string, range: array} */
    public function check(Product $product, string $priceType, ?int $departmentId, float $priceNormalized, CarbonInterface|string|null $date = null): array
    {
        $range = $this->resolve($product, $priceType, $departmentId, $date);
        $ok = $priceNormalized >= $range['min'] && $priceNormalized <= $range['max'];

        $label = $priceType === 'compra' ? 'compra' : 'venta';
        $reason = $ok ? null : sprintf(
            'Precio de %s fuera del rango vigente (%s – %s)',
            $label, number_format($range['min'], 2), number_format($range['max'], 2)
        );

        return [
            'ok' => $ok,
            'action' => $ok ? 'accept' : config('agrodata.price_range.out_of_range_action', 'review'),
            'reason' => $reason,
            'range' => $range,
        ];
    }
}
