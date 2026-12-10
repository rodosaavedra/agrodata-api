<?php

namespace App\Services;

use App\Models\RoadReport;
use App\Models\RoadSegment;
use App\Models\RoadSegmentStatus;

class RoadStatusService
{
    public function computeAll(): void
    {
        RoadSegment::where('is_active', true)->each(fn (RoadSegment $s) => $this->computeSegment($s));
    }

    /** Estado del tramo según votos ponderados de reportes vigentes. */
    public function computeSegment(RoadSegment $segment): RoadSegmentStatus
    {
        $reports = RoadReport::where('road_segment_id', $segment->id)->where('expires_at', '>', now())->get();

        if ($reports->isEmpty()) {
            return RoadSegmentStatus::updateOrCreate(['road_segment_id' => $segment->id], [
                'status' => 'sin_datos', 'reason' => null, 'reports_count' => 0, 'confidence' => 0,
                'fuel_available' => null, 'avg_wait_minutes' => null, 'last_report_at' => null, 'computed_at' => now(),
            ]);
        }

        $votes = ['expedita' => 0.0, 'precaucion' => 0.0, 'bloqueada' => 0.0];
        foreach ($reports as $r) {
            $votes[$r->status->value] += $r->weight;
        }

        arsort($votes);
        $status = array_key_first($votes);

        // Un bloqueo necesita respaldo: dos reportes nuevos o uno de usuario verificado
        if ($status === 'bloqueada' && $votes['bloqueada'] < config('agrodata.road.min_block_weight')) {
            $status = 'precaucion';
        }

        $reason = $reports->filter(fn ($r) => $r->status->value === $status && $r->reason->value !== 'normal')
            ->map(fn ($r) => $r->reason->value)->countBy()->sortDesc()->keys()->first();

        $latest = $reports->sortByDesc('created_at')->first();

        return RoadSegmentStatus::updateOrCreate(['road_segment_id' => $segment->id], [
            'status' => $status,
            'reason' => $reason,
            'reports_count' => $reports->count(),
            'confidence' => (int) min(100, round($reports->sum('weight') * 10)),
            'fuel_available' => $reports->sortByDesc('created_at')->first(fn ($r) => $r->fuel_available !== null)?->fuel_available,
            'avg_wait_minutes' => $reports->whereNotNull('wait_time_minutes')->avg('wait_time_minutes')
                ? (int) round($reports->whereNotNull('wait_time_minutes')->avg('wait_time_minutes')) : null,
            'last_report_at' => $latest->created_at,
            'computed_at' => now(),
        ]);
    }
}
