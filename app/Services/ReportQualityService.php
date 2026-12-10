<?php

namespace App\Services;

use App\Models\AnomalyFlag;
use App\Models\PriceReport;
use App\Models\Product;
use Illuminate\Support\Collection;

class ReportQualityService
{
    /** Marca como atípicos (MAD robusto) los reportes recientes lejanos a la mediana. Devuelve cuántos marcó. */
    public function flagOutliers(Product $product): int
    {
        $cfg = config('agrodata.index');
        $flagged = 0;

        foreach (['compra', 'venta'] as $type) {
            $rows = PriceReport::where('product_id', $product->id)
                ->where('price_type', $type)
                ->where('status', 'active')
                ->where('is_outlier', false)
                ->whereNotNull('price_normalized')
                ->where('created_at', '>=', now()->subDays($cfg['window_days']))
                ->get();

            if ($rows->count() < $cfg['min_reports_for_outliers']) {
                continue;
            }

            $values = $rows->pluck('price_normalized')->map(fn ($v) => (float) $v)->sort()->values();
            $median = $this->median($values);
            $mad = $this->median($values->map(fn ($v) => abs($v - $median))->sort()->values());
            $limit = max($mad > 0 ? $cfg['mad_threshold'] * 1.4826 * $mad : 0.30 * $median, 0.05 * $median);

            foreach ($rows as $r) {
                if (abs($r->price_normalized - $median) > $limit) {
                    $r->update(['is_outlier' => true, 'status' => 'review', 'status_reason' => 'atipico_estadistico']);
                    AnomalyFlag::create([
                        'type' => 'price_outlier',
                        'severity' => 'low',
                        'user_id' => $r->user_id,
                        'subject_type' => $r->getMorphClass(),
                        'subject_id' => $r->id,
                        'details' => ['median' => $median, 'price' => $r->price_normalized, 'limit' => $limit],
                    ]);
                    $flagged++;
                }
            }
        }

        return $flagged;
    }

    private function median(Collection $sorted): float
    {
        $count = $sorted->count();
        $mid = intdiv($count, 2);

        return $count % 2 ? $sorted[$mid] : ($sorted[$mid - 1] + $sorted[$mid]) / 2;
    }
}
