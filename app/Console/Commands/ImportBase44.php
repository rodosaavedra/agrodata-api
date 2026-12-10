<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Municipality;
use App\Models\RoadReport;
use App\Models\RoadSegment;
use App\Models\User;
use App\Services\PriceReportService;
use App\Support\Phone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportBase44 extends Command
{
    protected $signature = 'import:base44 {dir : Carpeta con price_reports.json y road_reports.json exportados de Base44}';

    protected $description = 'Importa PriceReport y RoadReport de Base44 normalizando unidades y marcando datos fuera de rango.';

    public function handle(PriceReportService $service): int
    {
        $dir = rtrim($this->argument('dir'), '/');

        $this->importPrices("$dir/price_reports.json", $service);
        $this->importRoads("$dir/road_reports.json");

        $this->call('indices:compute');
        $this->call('roads:compute');

        return self::SUCCESS;
    }

    private function rows(string $file): array
    {
        if (! is_file($file)) {
            $this->warn("No existe $file, se omite.");

            return [];
        }

        return json_decode(file_get_contents($file), true) ?? [];
    }

    private function importPrices(string $file, PriceReportService $service): void
    {
        $ok = $skipped = 0;

        foreach ($this->rows($file) as $row) {
            $departmentId = Department::where('slug', Str::slug($row['department'] ?? ''))->value('id');
            if (! $departmentId) {
                $skipped++;
                continue;
            }

            $municipalityId = ! empty($row['municipality'])
                ? Municipality::where('department_id', $departmentId)->where('slug', Str::slug($row['municipality']))->value('id')
                : null;

            try {
                $service->create($this->userFor($row), [
                    'product' => $row['product'],
                    'unit' => $row['unit'],
                    'price' => $row['price'],
                    'price_type' => $row['price_type'],
                    'department_id' => $departmentId,
                    'municipality_id' => $municipalityId,
                    'municipality_text' => $row['municipality'] ?? null,
                    'participant_type' => $row['participant_type'],
                    'quantity' => $row['quantity'] ?? null,
                    'comment' => $row['comment'] ?? null,
                    'whatsapp' => Phone::normalize($row['whatsapp'] ?? null),
                    'validations_confirm' => $row['validations_confirm'] ?? 0,
                    'validations_similar' => $row['validations_similar'] ?? 0,
                    'validations_disagree' => $row['validations_disagree'] ?? 0,
                    'created_at' => $row['created_date'] ?? now(),
                ], [], imported: true);
                $ok++;
            } catch (\Throwable $e) {
                $skipped++;
                $this->warn('Omitido: '.($row['id'] ?? '?').' → '.$e->getMessage());
            }
        }

        $this->info("PriceReport: $ok importados, $skipped omitidos (los fuera de rango quedan en revisión).");
    }

    private function importRoads(string $file): void
    {
        $n = 0;

        foreach ($this->rows($file) as $row) {
            $departmentId = Department::where('slug', Str::slug($row['department'] ?? ''))->value('id');
            if (! $departmentId || empty($row['route_name'])) {
                continue;
            }

            $segment = RoadSegment::firstOrCreate(
                ['slug' => Str::slug($row['route_name'])],
                ['name' => $row['route_name'], 'department_id' => $departmentId]
            );

            RoadReport::create([
                'road_segment_id' => $segment->id,
                'user_id' => $this->userFor($row)->id,
                'department_id' => $departmentId,
                'route_name' => $row['route_name'],
                'status' => $row['status'],
                'reason' => $row['reason'] ?? 'normal',
                'comment' => $row['comment'] ?? null,
                'fuel_available' => $row['fuel_available'] ?? null,
                'wait_time_minutes' => $row['wait_time_minutes'] ?? null,
                'latitude' => $row['latitude'] ?? null,
                'longitude' => $row['longitude'] ?? null,
                'expires_at' => now(),                       // histórico: no afecta el estado actual
                'created_at' => $row['created_date'] ?? now(),
                'updated_at' => $row['created_date'] ?? now(),
            ]);
            $n++;
        }

        $this->info("RoadReport: $n importados (revisa los tramos creados y unifica nombres duplicados).");
    }

    private function userFor(array $row): User
    {
        $email = strtolower($row['created_by'] ?? 'importado@agrodata.local');

        return User::firstOrCreate(['email' => $email], [
            'name' => $row['reporter_name'] ?? Str::before($email, '@'),
            'password' => Hash::make(Str::random(32)),   // deberán usar "olvidé mi contraseña" o Google
            'participant_type' => $row['participant_type'] ?? null,
            'whatsapp' => Phone::normalize($row['whatsapp'] ?? null),
        ]);
    }
}
