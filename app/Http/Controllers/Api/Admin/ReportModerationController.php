<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PriceReportResource;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\PriceReport;
use App\Models\Product;
use App\Models\Unit;
use App\Services\ConversionService;
use App\Services\IndexService;
use App\Services\PriceRangeResolver;
use App\Services\ReputationService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportModerationController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:all,active,review,rejected'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'price_type' => ['nullable', 'in:compra,venta'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = PriceReport::with([
            'product',
            'unit',
            'department',
            'municipality',
            'user',
        ]);

        $status = $data['status'] ?? 'review';

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if (!empty($data['product_id'])) {
            $query->where('product_id', $data['product_id']);
        }

        if (!empty($data['price_type'])) {
            $query->where('price_type', $data['price_type']);
        }

        if (!empty($data['department_id'])) {
            $query->where('department_id', $data['department_id']);
        }

        return PriceReportResource::collection(
            $query->latest()->paginate($data['per_page'] ?? 30)
        );
    }

    public function reference(
        Request $request,
        PriceReport $report,
        PriceRangeResolver $ranges,
        ConversionService $conversion
    ) {
        $data = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);

        $product = Product::with('standardUnit')
            ->findOrFail($data['product_id'] ?? $report->product_id);

        $unitId = $data['unit_id'] ?? $report->unit_id;
        $unit = Unit::findOrFail($unitId);

        $link = $product->units()
            ->where('units.id', $unit->id)
            ->first();

        if (!$link) {
            throw ValidationException::withMessages([
                'unit_id' => 'La unidad seleccionada no está habilitada para este producto.',
            ]);
        }

        $normalizedPrice = null;

        if ($link->pivot->is_indexable) {
            $normalizedPrice = $conversion->toStandard(
                $product,
                $unit,
                (float) $report->price
            );
        }

        $departmentId = array_key_exists('department_id', $data)
            ? $data['department_id']
            : $report->department_id;

        $range = $ranges->resolveForModeration(
            $product,
            $report->price_type->value,
            $departmentId
        );

        $classification = 'not_comparable';

        if ($range['available'] && $normalizedPrice !== null) {
            if ($normalizedPrice < $range['min']) {
                $classification = 'below';
            } elseif ($normalizedPrice > $range['max']) {
                $classification = 'above';
            } else {
                $classification = 'within';
            }
        }

        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
            ],
            'unit' => [
                'id' => $unit->id,
                'name' => $unit->name,
            ],
            'price_type' => $report->price_type->value,
            'price_submitted' => (float) $report->price,
            'price_normalized' => $normalizedPrice,
            'reference' => $range,
            'classification' => $classification,
        ]);
    }

    public function update(
        Request $request,
        PriceReport $report,
        IndexService $indices,
        ReputationService $reputation,
        ConversionService $conversion
    ) {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject,correct'],
            'reason' => ['nullable', 'string', 'max:150'],
            'product_id' => ['sometimes', 'required', 'integer', 'exists:products,id'],
            'unit_id' => ['sometimes', 'required', 'integer', 'exists:units,id'],
            'department_id' => ['sometimes', 'required', 'integer', 'exists:departments,id'],
            'municipality_id' => ['sometimes', 'nullable', 'integer', 'exists:municipalities,id'],
        ]);

        return DB::transaction(function () use (
            $data,
            $report,
            $indices,
            $reputation,
            $conversion
        ) {
            $report->loadMissing('user');

            $oldStatus = $report->status->value;
            $oldDimensions = [
                'product_id' => $report->product_id,
                'price_type' => $report->price_type->value,
                'department_id' => $report->department_id,
                'participant_type' => $report->participant_type->value,
            ];

            $old = $report->only([
                'product_id',
                'unit_id',
                'department_id',
                'municipality_id',
                'price_normalized',
                'status',
                'is_outlier',
                'status_reason',
            ]);

            $correctionFields = [
                'product_id',
                'unit_id',
                'department_id',
                'municipality_id',
            ];

            $hasCorrection = collect($correctionFields)
                ->contains(fn ($field) => array_key_exists($field, $data));

            if ($hasCorrection) {
                $productId = $data['product_id'] ?? $report->product_id;
                $unitId = $data['unit_id'] ?? $report->unit_id;
                $departmentId = $data['department_id'] ?? $report->department_id;
                $municipalityId = array_key_exists('municipality_id', $data)
                    ? $data['municipality_id']
                    : $report->municipality_id;

                $product = Product::with('standardUnit')->findOrFail($productId);
                $unit = Unit::findOrFail($unitId);

                $link = $product->units()
                    ->where('units.id', $unit->id)
                    ->first();

                if (!$link) {
                    throw ValidationException::withMessages([
                        'unit_id' => 'La unidad seleccionada no está habilitada para este producto.',
                    ]);
                }

                if ($municipalityId !== null) {
                    $municipality = Municipality::findOrFail($municipalityId);

                    if ((int) $municipality->department_id !== (int) $departmentId) {
                        throw ValidationException::withMessages([
                            'municipality_id' => 'El municipio no pertenece al departamento seleccionado.',
                        ]);
                    }
                }

                $normalizedPrice = null;

                if ($link->pivot->is_indexable) {
                    $normalizedPrice = $conversion->toStandard(
                        $product,
                        $unit,
                        (float) $report->price
                    );
                }

                $report->product_id = $productId;
                $report->unit_id = $unitId;
                $report->department_id = $departmentId;
                $report->municipality_id = $municipalityId;
                $report->price_normalized = $normalizedPrice;
            }

            if ($data['action'] === 'approve') {
                $report->status = 'active';
                $report->is_outlier = false;
                $report->status_reason = null;
            } elseif ($data['action'] === 'reject') {
                $report->status = 'rejected';
                $report->status_reason = $data['reason'] ?? 'rechazado_por_moderador';
            }

            $report->save();

            $newStatus = $report->status->value;

            if ($oldStatus !== $newStatus) {
                if ($newStatus === 'active') {
                    $reputation->award($report->user, 'report_approved', $report);
                } elseif ($newStatus === 'rejected') {
                    $reputation->award($report->user, 'report_rejected', $report);
                }
            }

            $new = $report->only([
                'product_id',
                'unit_id',
                'department_id',
                'municipality_id',
                'price_normalized',
                'status',
                'is_outlier',
                'status_reason',
            ]);

            Audit::log(
                'report.moderated.' . $data['action'],
                $report,
                $old,
                $new
            );

            $newDimensions = [
                'product_id' => $report->product_id,
                'price_type' => $report->price_type->value,
                'department_id' => $report->department_id,
                'participant_type' => $report->participant_type->value,
            ];

            $dimensions = [$oldDimensions, $newDimensions];
            $processed = [];

            foreach ($dimensions as $dimension) {
                $key = implode('|', $dimension);

                if (isset($processed[$key])) {
                    continue;
                }

                $processed[$key] = true;

                $indices->recomputeDimensions(
                    (int) $dimension['product_id'],
                    $dimension['price_type'],
                    (int) $dimension['department_id'],
                    $dimension['participant_type']
                );
            }

            return new PriceReportResource(
                $report->fresh([
                    'product',
                    'unit',
                    'department',
                    'municipality',
                    'user',
                ])
            );
        });
    }
}
