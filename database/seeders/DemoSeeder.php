<?php

namespace Database\Seeders;

use App\Enums\VerificationStatus;
use App\Models\Department;
use App\Models\ExchangeRate;
use App\Models\RoadReport;
use App\Models\RoadSegment;
use App\Models\User;
use App\Services\PriceReportService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/**
 * Datos de DEMOSTRACIÓN para ver la app con contenido. No usar en producción.
 *   php artisan db:seed --class=DemoSeeder
 * Se puede ejecutar varias veces (agrega más reportes).
 */
class DemoSeeder extends Seeder
{
    public function run(PriceReportService $service): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder no se ejecuta en producción.');

            return;
        }

        mt_srand(42);

        $deptIds = Department::whereIn('code', ['SCZ', 'CBBA', 'LPZ'])->pluck('id', 'code');
        $types = ['productor', 'comprador', 'acopiador', 'agroindustria'];

        $users = collect(range(1, 8))->map(function (int $i) use ($types, $deptIds) {
            $user = User::firstOrCreate(['email' => "demo{$i}@agrodata.local"], [
                'name' => "Usuario Demo {$i}",
                'password' => Str::random(24),
                'participant_type' => $types[$i % count($types)],
                'department_id' => $deptIds['SCZ'],
            ]);

            $user->forceFill([
                'verification_status' => $i <= 4 ? VerificationStatus::Verified : VerificationStatus::None,
                'verified_at' => $i <= 4 ? now() : null,
                'consent_accepted_at' => now(),
            ])->save();

            return $user->refresh();
        });

        // slug => [precio base en unidad estándar, unidad]
        $base = [
            'soya' => [2400, 'tonelada'], 'maiz' => [1200, 'tonelada'], 'sorgo' => [950, 'tonelada'],
            'expeller' => [1800, 'tonelada'], 'cascarilla' => [470, 'tonelada'],
            'ganado_bovino' => [250, 'arroba'], 'porcino' => [20, 'kilo'], 'avicola' => [14, 'kilo'],
        ];

        $n = 0;
        foreach ($base as $slug => [$price, $unit]) {
            for ($day = 9; $day >= 0; $day--) {
                foreach ($users->random(3) as $user) {
                    $drift = 1 + (mt_rand(-30, 30) / 1000) + ((9 - $day) * 0.002); // leve tendencia al alza
                    $at = now()->subDays($day)->subMinutes(mt_rand(0, 600));

                    $service->create($user, [
                        'product' => $slug,
                        'unit' => $unit,
                        'price' => round($price * $drift, 2),
                        'price_type' => mt_rand(0, 1) ? 'compra' : 'venta',
                        'department_id' => $deptIds->random(),
                        'participant_type' => $user->participant_type->value,
                        'comment' => mt_rand(0, 4) === 0 ? 'Precio estable esta semana' : null,
                        'created_at' => $at,
                    ], [], imported: true);
                    $n++;
                }
            }
        }

        // Rutas de ejemplo
        $segments = [
            ['Santa Cruz - Cochabamba (Ruta antigua)', 'SCZ', 'expedita', 'normal', true, null],
            ['Trinidad - Rurrenabaque', 'SCZ', 'bloqueada', 'inundacion', false, 240],
            ['La Paz - Oruro', 'LPZ', 'expedita', 'normal', true, null],
        ];
        foreach ($segments as [$name, $code, $status, $reason, $fuel, $wait]) {
            $segment = RoadSegment::firstOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'department_id' => $deptIds[$code],
            ]);

            RoadReport::create([
                'road_segment_id' => $segment->id,
                'user_id' => $users->first()->id,
                'department_id' => $deptIds[$code],
                'route_name' => $name,
                'status' => $status,
                'reason' => $reason,
                'fuel_available' => $fuel,
                'wait_time_minutes' => $wait,
                'weight' => 10,                      // usuario verificado
                'expires_at' => now()->addHours(12),
            ]);
        }

        // Indicadores de ejemplo (marcados como DEMO: reemplazar por una fuente real desde el admin)
        foreach (['oficial' => 6.96, 'paralelo' => 10.50, 'ufv' => 2.63, 'soya_chicago' => 385] as $type => $value) {
            ExchangeRate::create([
                'type' => $type, 'value' => $value, 'source' => 'DEMO: reemplazar con fuente real',
                'is_manual' => true, 'fetched_at' => now(),
            ]);
        }

        Artisan::call('indices:compute');
        Artisan::call('roads:compute');

        $this->command?->info("Demo cargada: {$n} reportes, 3 tramos, indicadores y índices calculados.");
    }
}
