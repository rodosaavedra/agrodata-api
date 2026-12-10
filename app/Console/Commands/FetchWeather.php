<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\WeatherSnapshot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class FetchWeather extends Command
{
    protected $signature = 'weather:fetch';

    protected $description = 'Guarda clima actual y pronóstico de 7 días por departamento (capital).';

    public function handle(): int
    {
        foreach (Department::whereNotNull('latitude')->get() as $d) {
            $res = Http::timeout(15)->get(config('agrodata.weather.url'), [
                'latitude' => $d->latitude,
                'longitude' => $d->longitude,
                'current' => 'temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code',
                'daily' => 'temperature_2m_max,temperature_2m_min,precipitation_probability_max,weather_code',
                'timezone' => config('agrodata.weather.timezone'),
                'forecast_days' => 7,
            ]);

            if (! $res->ok()) {
                $this->warn("Sin datos para {$d->name} (HTTP {$res->status()})");
                continue;
            }

            $json = $res->json();
            $current = $json['current'];
            $daily = $json['daily'];

            $forecast = collect($daily['time'])->map(fn ($date, $i) => [
                'date' => $date,
                'max' => $daily['temperature_2m_max'][$i],
                'min' => $daily['temperature_2m_min'][$i],
                'rain_probability' => $daily['precipitation_probability_max'][$i],
                'condition' => $this->describe((int) $daily['weather_code'][$i]),
            ])->all();

            WeatherSnapshot::create([
                'department_id' => $d->id,
                'temperature' => $current['temperature_2m'],
                'humidity' => (int) $current['relative_humidity_2m'],
                'wind_kmh' => $current['wind_speed_10m'],
                'rain_probability' => (int) ($daily['precipitation_probability_max'][0] ?? 0),
                'condition' => $this->describe((int) $current['weather_code']),
                'forecast' => $forecast,
                'fetched_at' => now(),
            ]);
        }

        WeatherSnapshot::where('fetched_at', '<', now()->subDays(3))->delete();
        $this->info('Clima actualizado.');

        return self::SUCCESS;
    }

    private function describe(int $code): string
    {
        return match (true) {
            $code === 0 => 'Despejado',
            $code <= 3 => 'Parcialmente nublado',
            in_array($code, [45, 48], true) => 'Niebla',
            $code >= 51 && $code <= 57 => 'Llovizna',
            $code >= 61 && $code <= 67 => 'Lluvia',
            $code >= 71 && $code <= 77 => 'Nieve',
            $code >= 80 && $code <= 82 => 'Chubascos',
            $code >= 95 => 'Tormenta',
            default => 'Variable',
        };
    }
}
