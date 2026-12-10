<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PriceReportResource;
use App\Models\PriceReport;
use App\Services\IndexService;
use App\Services\ReputationService;
use App\Support\Audit;
use Illuminate\Http\Request;

class ReportModerationController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['active', 'review', 'rejected'], true) ? $request->query('status') : 'review';

        return PriceReportResource::collection(
            PriceReport::with(['product', 'unit', 'department', 'municipality', 'user'])
                ->where('status', $status)->latest()->paginate(30)
        );
    }

    public function update(Request $request, PriceReport $report, IndexService $indices, ReputationService $reputation)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'reason' => ['nullable', 'string', 'max:150'],
        ]);

        $old = $report->only(['status', 'is_outlier', 'status_reason']);

        if ($data['action'] === 'approve') {
            $report->update(['status' => 'active', 'is_outlier' => false, 'status_reason' => null]);
            $reputation->award($report->user, 'report_approved', $report);
        } else {
            $report->update(['status' => 'rejected', 'status_reason' => $data['reason'] ?? 'rechazado_por_moderador']);
            $reputation->award($report->user, 'report_rejected', $report);
        }

        Audit::log('report.moderated.'.$data['action'], $report, $old, $report->only(['status', 'is_outlier', 'status_reason']));
        $indices->recomputeFor($report->load('product'));

        return new PriceReportResource($report->load(['product', 'unit', 'department', 'municipality', 'user']));
    }
}
