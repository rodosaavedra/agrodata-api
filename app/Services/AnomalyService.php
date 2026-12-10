<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\AnomalyFlag;
use App\Models\PriceIndex;
use App\Models\PriceReport;

class AnomalyService
{
    /** Reglas de manipulación al crear un reporte: dispositivo/IP compartidos y saltos bruscos. */
    public function inspect(PriceReport $r): void
    {
        if ($r->device_hash) {
            $shared = PriceReport::where('device_hash', $r->device_hash)
                ->where('user_id', '!=', $r->user_id)
                ->where('product_id', $r->product_id)
                ->where('created_at', '>=', now()->subDay())
                ->exists();

            if ($shared) {
                $r->weight = round($r->weight * 0.5, 2);
                $this->flag('shared_device', 'medium', $r, ['rule' => 'varias cuentas, mismo dispositivo']);
            }
        }

        if ($r->ip_hash) {
            $users = PriceReport::where('ip_hash', $r->ip_hash)
                ->where('created_at', '>=', now()->subDay())
                ->distinct()
                ->count('user_id');

            // Solo señal de riesgo: muchas conexiones móviles comparten IP
            if ($users >= 3) {
                $this->flag('shared_ip', 'low', $r, ['users' => $users]);
            }
        }

        $index = PriceIndex::where('product_id', $r->product_id)
            ->where('price_type', 'general')->where('scope_type', 'national')->where('scope_value', 'all')
            ->orderByDesc('date')->first();

        if ($index && $index->confidence >= 50 && $r->price_normalized !== null && $index->weighted_avg > 0) {
            $deviation = abs($r->price_normalized - $index->weighted_avg) / $index->weighted_avg;

            if ($deviation > 0.25 && $r->status === ReportStatus::Active) {
                $r->status = ReportStatus::Review;
                $r->status_reason = 'salto_de_precio';
                $this->flag('price_jump', 'medium', $r, ['deviation' => round($deviation * 100, 1)]);
            }
        }

        $r->save();
    }

    private function flag(string $type, string $severity, PriceReport $r, array $details): void
    {
        AnomalyFlag::create([
            'type' => $type,
            'severity' => $severity,
            'user_id' => $r->user_id,
            'subject_type' => $r->getMorphClass(),
            'subject_id' => $r->id,
            'details' => $details,
        ]);
    }
}
