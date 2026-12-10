<?php

namespace App\Services;

use App\Models\PriceReport;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PriceReportService
{
    public function __construct(
        private ConversionService $conversion,
        private ReputationService $reputation,
        private AnomalyService $anomalies,
        private IndexService $indices,
    ) {}

    /**
     * Crea un reporte aplicando conversión de unidades, validación de rango, peso y antimanipulación.
     * $data: product (slug), unit (slug), price, price_type, department_id, municipality_id?, municipality_text?,
     *        participant_type, quantity?, comment?, whatsapp?
     */
    public function create(User $user, array $data, array $meta = [], bool $imported = false): PriceReport
    {
        $product = Product::with('standardUnit')->where('slug', $data['product'])->where('is_active', true)->firstOrFail();
        $unit = Unit::where('slug', $data['unit'])->firstOrFail();
        $link = $product->units()->where('units.id', $unit->id)->first();

        if (! $link) {
            throw ValidationException::withMessages(['unit' => 'Unidad no permitida para este producto.']);
        }

        if (! $imported) {
            $duplicate = PriceReport::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->where('price_type', $data['price_type'])
                ->where('department_id', $data['department_id'])
                ->where('created_at', '>=', now()->subHours(config('agrodata.duplicate_hours')))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages(['price' => 'Ya registraste este precio en las últimas 24 horas.']);
            }
        }

        $normalized = $link->pivot->is_indexable
            ? $this->conversion->toStandard($product, $unit, (float) $data['price'])
            : null;

        $status = 'active';
        $reason = null;
        $outlier = false;

        if ($normalized !== null && ($normalized < $product->min_price || $normalized > $product->max_price)) {
            $status = 'review';
            $reason = 'fuera_de_rango';
            $outlier = true;
        }

        $report = PriceReport::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'price' => $data['price'],
            'price_normalized' => $normalized,
            'price_type' => $data['price_type'],
            'department_id' => $data['department_id'],
            'municipality_id' => $data['municipality_id'] ?? null,
            'municipality_text' => $data['municipality_text'] ?? null,
            'participant_type' => $data['participant_type'],
            'quantity' => $data['quantity'] ?? null,
            'comment' => $data['comment'] ?? null,
            'whatsapp' => $data['whatsapp'] ?? $user->whatsapp,
            'weight' => $this->reputation->baseWeight($user),
            'reporter_verified' => $user->isVerified(),
            'is_outlier' => $outlier,
            'status' => $status,
            'status_reason' => $reason,
            'validations_confirm' => $data['validations_confirm'] ?? 0,
            'validations_similar' => $data['validations_similar'] ?? 0,
            'validations_disagree' => $data['validations_disagree'] ?? 0,
            'ip_hash' => $meta['ip_hash'] ?? null,
            'device_hash' => $meta['device_hash'] ?? null,
            'created_at' => $data['created_at'] ?? now(),
            'updated_at' => $data['created_at'] ?? now(),
        ]);

        if (! $imported) {
            $this->reputation->award($user, 'report_created', $report);
            $this->anomalies->inspect($report);

            if ($report->status->value === 'active') {
                $this->indices->recomputeFor($report);
            }
        }

        return $report->load(['product', 'unit', 'department', 'municipality', 'user']);
    }
}
