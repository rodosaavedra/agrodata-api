<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\WeatherSnapshot;
use Illuminate\Http\Request;

class WeatherController extends Controller
{
    /** Último clima por departamento (o uno solo con ?department_id=). */
    public function index(Request $request)
    {
        $departments = Department::query()
            ->when($request->filled('department_id'), fn ($q) => $q->where('id', $request->integer('department_id')))
            ->get();

        $data = $departments->map(function (Department $d) {
            $w = WeatherSnapshot::where('department_id', $d->id)->latest('fetched_at')->first();

            return $w ? [
                'department_id' => $d->id,
                'department' => $d->name,
                'temperature' => $w->temperature,
                'humidity' => $w->humidity,
                'wind_kmh' => $w->wind_kmh,
                'rain_probability' => $w->rain_probability,
                'condition' => $w->condition,
                'forecast' => $w->forecast,
                'alerts' => $this->alerts($w),
                'fetched_at' => $w->fetched_at->toIso8601String(),
            ] : null;
        })->filter()->values();

        return ['data' => $data];
    }

    private function alerts(WeatherSnapshot $w): array
    {
        $alerts = [];
        if ($w->rain_probability >= 70) {
            $alerts[] = ['type' => 'lluvia', 'message' => 'Alta probabilidad de lluvia: afecta cosecha, secado y transporte.'];
        }
        if ($w->wind_kmh >= 40) {
            $alerts[] = ['type' => 'viento', 'message' => 'Viento fuerte.'];
        }
        if ($w->temperature <= 2) {
            $alerts[] = ['type' => 'helada', 'message' => 'Riesgo de helada.'];
        }

        return $alerts;
    }
}
