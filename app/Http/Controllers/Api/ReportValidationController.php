<?php

namespace App\Http\Controllers\Api;

use App\Enums\ValidationType;
use App\Http\Controllers\Controller;
use App\Models\PriceReport;
use App\Models\ReportValidation;
use App\Services\ReputationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportValidationController extends Controller
{
    /** Validación comunitaria: confirm | similar | disagree (una por usuario y reporte). */
    public function store(Request $request, PriceReport $report, ReputationService $reputation)
    {
        $data = $request->validate(['type' => ['required', Rule::enum(ValidationType::class)]]);

        abort_if($report->user_id === $request->user()->id, 403, 'No puedes validar tu propio reporte.');
        abort_unless($report->status->value === 'active', 422, 'Este reporte no admite validaciones.');

        DB::transaction(function () use ($request, $report, $data, $reputation) {
            $validation = ReportValidation::updateOrCreate(
                ['price_report_id' => $report->id, 'user_id' => $request->user()->id],
                ['type' => $data['type']]
            );

            if ($validation->wasRecentlyCreated) {
                $reputation->award($report->user, 'validation_'.$data['type'], $report);
            }

            $counts = ReportValidation::where('price_report_id', $report->id)
                ->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

            $report->forceFill([
                'validations_confirm' => (int) ($counts['confirm'] ?? 0),
                'validations_similar' => (int) ($counts['similar'] ?? 0),
                'validations_disagree' => (int) ($counts['disagree'] ?? 0),
            ]);

            // Muchas objeciones y pocas confirmaciones: pasa a revisión
            if ($report->validations_disagree >= 3 && $report->validations_disagree > ($report->validations_confirm + $report->validations_similar)) {
                $report->status = 'review';
                $report->status_reason = 'objetado_por_comunidad';
            }

            $report->save();
        });

        return ['data' => [
            'confirm' => $report->validations_confirm,
            'similar' => $report->validations_similar,
            'disagree' => $report->validations_disagree,
            'status' => $report->status->value,
        ]];
    }
}
