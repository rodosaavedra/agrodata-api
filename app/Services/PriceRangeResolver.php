<?php

namespace App\Services;

use App\Models\PriceRange;
use App\Models\Product;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class PriceRangeResolver
{
    public function resolve(
        Product $product,
        string $priceType,
        ?int $departmentId = null,
        CarbonInterface|string|null $date = null
    ): array {
        $date = $date
            ? Carbon::parse($date)->toDateString()
            : now()->toDateString();

        [$minCol, $maxCol] = $priceType === 'compra'
            ? ['purchase_min', 'purchase_max']
            : ['sale_min', 'sale_max'];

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
            ->whereNotNull($minCol)
            ->whereNotNull($maxCol)
            ->orderByRaw('department_id IS NULL')
            ->orderByDesc('id')
            ->get();

        if ($range = $candidates->first()) {
            return [
                'min' => (float) $range->{$minCol},
                'max' => (float) $range->{$maxCol},
                'source' => $range->department_id
                    ? 'range_department'
                    : 'range_national',
                'range_id' => $range->id,
                'valid_from' => $range->valid_from->toDateString(),
                'valid_to' => $range->valid_to->toDateString(),
            ];
        }

        return [
            'min' => (float) $product->min_price,
            'max' => (float) $product->max_price,
            'source' => 'product_default',
            'range_id' => null,
            'valid_from' => null,
            'valid_to' => null,
        ];
    }

    public function resolveForModeration(
        Product $product,
        string $priceType,
        ?int $departmentId = null,
        CarbonInterface|string|null $date = null
    ): array {
        $date = $date
            ? Carbon::parse($date)->toDateString()
            : now()->toDateString();

        [$minCol, $maxCol] = $priceType === 'compra'
            ? ['purchase_min', 'purchase_max']
            : ['sale_min', 'sale_max'];

        $query = PriceRange::query()
            ->where('product_id', $product->id)
            ->where('is_active', true)
            ->whereDate('valid_from', '<=', $date)
            ->whereDate('valid_to', '>=', $date)
            ->whereNotNull($minCol)
            ->whereNotNull($maxCol)
            ->where(function ($q) use ($departmentId) {
                if ($departmentId !== null) {
                    $q->where('department_id', $departmentId);
                } else {
                    $q->whereNull('department_id');
                }
            });

        $range = $query
            ->orderByDesc('id')
            ->first();

        if (!$range && $departmentId !== null) {
            $range = PriceRange::query()
                ->where('product_id', $product->id)
                ->where('is_active', true)
                ->whereNull('department_id')
                ->whereDate('valid_from', '<=', $date)
                ->whereDate('valid_to', '>=', $date)
                ->whereNotNull($minCol)
                ->whereNotNull($maxCol)
                ->orderByDesc('id')
                ->first();
        }

        if (!$range) {
            return [
                'available' => false,
                'min' => null,
                'max' => null,
                'average' => null,
                'source' => null,
                'range_id' => null,
                'valid_from' => null,
                'valid_to' => null,
                'price_type' => $priceType,
            ];
        }

        $min = (float) $range->{$minCol};
        $max = (float) $range->{$maxCol};

        return [
            'available' => true,
            'min' => $min,
            'max' => $max,
            'average' => round(($min + $max) / 2, 2),
            'source' => $range->department_id
                ? 'range_department'
                : 'range_national',
            'range_id' => $range->id,
            'valid_from' => $range->valid_from->toDateString(),
            'valid_to' => $range->valid_to->toDateString(),
            'price_type' => $priceType,
        ];
    }

    public function check(
        Product $product,
        string $priceType,
        ?int $departmentId,
        float $priceNormalized,
        CarbonInterface|string|null $date = null
    ): array {
        $range = $this->resolve(
            $product,
            $priceType,
            $departmentId,
            $date
        );

        $ok = $priceNormalized >= $range['min']
            && $priceNormalized <= $range['max'];

        $label = $priceType === 'compra' ? 'compra' : 'venta';

        $reason = $ok ? null : sprintf(
            'Precio de %s fuera del rango vigente (%s - %s)',
            $label,
            number_format($range['min'], 2),
            number_format($range['max'], 2)
        );

        return [
            'ok' => $ok,
            'action' => $ok
                ? 'accept'
                : config('agrodata.price_range.out_of_range_action', 'review'),
            'reason' => $reason,
            'range' => $range,
        ];
    }
}
