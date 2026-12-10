<?php

namespace App\Console\Commands;

use App\Services\RoadStatusService;
use Illuminate\Console\Command;

class ComputeRoads extends Command
{
    protected $signature = 'roads:compute';

    protected $description = 'Recalcula el estado de cada tramo según los reportes vigentes.';

    public function handle(RoadStatusService $roads): int
    {
        $roads->computeAll();
        $this->info('Estado de rutas actualizado.');

        return self::SUCCESS;
    }
}
