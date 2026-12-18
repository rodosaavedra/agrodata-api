<?php

namespace App\Services;

use App\Models\PriceIndex;
use App\Models\PriceReport;
use App\Models\Product;
use Illuminate\Support\Collection;

class IndexService
{
    public function compute(
        Product $product,
        ?string $priceType = null,
        string $scopeType = 'national',
        string $scopeValue = 'all'
    ): ?PriceIndex {
        $cfg = config('agrodata.index');
        $now = now();

        $keys = [
            'product_id' => $product->id,
            'price_type' => $priceType ?? 'general',
            'scope_type' => $scopeType,
            'scope_value' => $scopeValue,
        ];

        $query = PriceReport::query()
            ->where('product_id', $product->id)
            ->where('status', 'active')
            ->where('is_outlier', false)
            ->whereNotNull('price_normalized')
            ->where('created_at', '>=', $now->copy()->subDays($cfg['window_days']));

        if ($priceType) {
            $query->where('price_type', $priceType);
        }

        if ($scopeType === 'department') {
            $query->where('department_id', (int) $scopeValue);
        }

        if ($scopeType === 'participant') {
            $query->where('participant_type', $scopeValue);
        }

        $reports = $query
            ->orderByDesc('created_at')
            ->get()
            ->unique('user_id')
            ->values();

        if ($reports->isEmpty()) {
            PriceIndex::where($keys)
                ->whereDate('date', $now->toDateString())
                ->delete();

            return null;
        }

        $items = $reports->map(function (PriceReport $r) use ($now, $cfg) {
            $ageDays = abs($r->created_at->diffInHours($now)) / 24;
            $recency = 0.5 ** ($ageDays / $cfg['half_life_days']);

            $quality = min(
                2.0,
                max(
                    0.2,
                    1 + 0.1 * ($r->validations_confirm + $r->validations_similar)
                    - 0.2 * $r->validations_disagree
                )
            );

            return [
                'price' => (float) $r->price_normalized,
                'w' => (float) $r->weight * $recency * $quality,
                'verified' => (bool) $r->reporter_verified,
                'age' => $ageDays,
            ];
        });

        if ($items->count() >= $cfg['min_reports_for_cap']) {
            $cap = $cfg['influence_cap'] * $items->sum('w');

            $items = $items->map(
                fn ($i) => [...$i, 'w' => min($i['w'], $cap)]
            );
        }

        $sumW = $items->sum('w');

        if ($sumW <= 0) {
            PriceIndex::where($keys)
                ->whereDate('date', $now->toDateString())
                ->delete();

            return null;
        }

        $n = $items->count();

        $avg = $items->sum(
            fn ($i) => $i['w'] * $i['price']
        ) / $sumW;

        $std = sqrt(
            $items->sum(
                fn ($i) => $i['w'] * (($i['price'] - $avg) ** 2)
            ) / $sumW
        );

        $cv = $avg > 0 ? $std / $avg : 0;

        $confidence = $this->confidence($items, $n, $cv);

        $prev = PriceIndex::where($keys)
            ->where('date', '<', $now->toDateString())
            ->orderByDesc('date')
            ->first();

        $week = PriceIndex::where($keys)
            ->where('date', '<=', $now->copy()->subDays(7)->toDateString())
            ->orderByDesc('date')
            ->first();

        return PriceIndex::updateOrCreate(
            [...$keys, 'date' => $now->toDateString()],
            [
                'weighted_avg' => round($avg, 2),
                'median' => round($this->weightedMedian($items), 2),
                'min_price' => $items->min('price'),
                'max_price' => $items->max('price'),
                'reports_count' => $n,
                'verified_count' => $items->where('verified', true)->count(),
                'confidence' => $confidence,
                'change_daily' => $this->pct($avg, $prev?->weighted_avg),
                'change_weekly' => $this->pct($avg, $week?->weighted_avg),
                'computed_at' => $now,
            ]
        );
    }

    public function recomputeFor(PriceReport $report): void
    {
        $this->recomputeDimensions(
            (int) $report->product_id,
            $report->price_type->value,
            (int) $report->department_id,
            $report->participant_type->value
        );
    }

    public function recomputeDimensions(
        int $productId,
        string $priceType,
        ?int $departmentId = null,
        ?string $participantType = null
    ): void {
        $product = Product::find($productId);

        if (!$product) {
            return;
        }

        foreach ([null, $priceType] as $type) {
            $this->compute($product, $type);

            if ($departmentId !== null) {
                $this->compute(
                    $product,
                    $type,
                    'department',
                    (string) $departmentId
                );
            }

            if ($participantType !== null && $participantType !== '') {
                $this->compute(
                    $product,
                    $type,
                    'participant',
                    $participantType
                );
            }
        }
    }

    private function confidence(Collection $items, int $n, float $cv): int
    {
        $c = config('agrodata.confidence');
        $window = config('agrodata.index.window_days');

        $volume = min(1, $n / $c['volume_target']) * $c['volume'];

        $verified = (
            $items->where('verified', true)->count() / $n
        ) * $c['verified'];

        $dispersion = max(0, 1 - ($cv / 0.25)) * $c['dispersion'];

        $recency = max(
            0,
            1 - ($items->avg('age') / $window)
        ) * $c['recency'];

        $score = (int) round(
            $volume + $verified + $dispersion + $recency
        );

        return $n < 3
            ? min($score, config('agrodata.index.limited_cap'))
            : min($score, 100);
    }

    private function weightedMedian(Collection $items): float
    {
        $sorted = $items->sortBy('price')->values();
        $half = $sorted->sum('w') / 2;
        $acc = 0;

        foreach ($sorted as $i) {
            $acc += $i['w'];

            if ($acc >= $half) {
                return $i['price'];
            }
        }

        return $sorted->last()['price'];
    }

    private function pct(float $new, ?float $old): ?float
    {
        return $old
            ? round((($new - $old) / $old) * 100, 2)
            : null;
    }
}
