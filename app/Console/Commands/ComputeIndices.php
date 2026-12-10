<?php

namespace App\Console\Commands;

use App\Enums\ParticipantType;
use App\Models\Department;
use App\Models\Product;
use App\Services\IndexService;
use App\Services\ReportQualityService;
use Illuminate\Console\Command;

class ComputeIndices extends Command
{
    protected $signature = 'indices:compute';

    protected $description = 'Marca atípicos y recalcula los índices ponderados (nacional, departamento, participante).';

    public function handle(IndexService $indices, ReportQualityService $quality): int
    {
        $departments = Department::pluck('id');
        $flagged = 0;

        foreach (Product::where('is_active', true)->get() as $product) {
            $flagged += $quality->flagOutliers($product);

            foreach ([null, 'compra', 'venta'] as $type) {
                $indices->compute($product, $type);

                foreach ($departments as $id) {
                    $indices->compute($product, $type, 'department', (string) $id);
                }
                foreach (ParticipantType::values() as $participant) {
                    $indices->compute($product, $type, 'participant', $participant);
                }
            }
        }

        $this->info("Índices recalculados. Atípicos marcados: {$flagged}");

        return self::SUCCESS;
    }
}
