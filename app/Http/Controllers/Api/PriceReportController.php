<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePriceReportRequest;
use App\Http\Resources\PriceReportResource;
use App\Models\PriceReport;
use App\Services\IndexService;
use App\Services\PriceReportService;
use App\Support\Audit;
use App\Support\RequestMeta;
use Illuminate\Http\Request;

class PriceReportController extends Controller
{
    public function latest(Request $request)
    {
        $query = PriceReport::with(['product', 'unit', 'department', 'municipality', 'user'])->where('status', 'active');

        if ($request->filled('product')) {
            $query->whereHas('product', fn ($q) => $q->where('slug', $request->query('product')));
        }

        return PriceReportResource::collection($query->latest()->paginate(min(100, $request->integer('per_page', 10) ?: 10)));
    }

    public function store(StorePriceReportRequest $request, PriceReportService $service)
    {
        $report = $service->create($request->user(), $request->validated(), RequestMeta::from($request));

        return (new PriceReportResource($report))->response()->setStatusCode(201);
    }

    /** Solo comentario, cantidad y WhatsApp dentro de la ventana de edición. Para corregir el precio: eliminar y volver a registrar. */
    public function update(Request $request, PriceReport $report)
    {
        $this->authorizeOwner($request, $report);

        $data = $request->validate([
            'comment' => ['sometimes', 'nullable', 'string', 'max:500'],
            'quantity' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'whatsapp' => ['sometimes', 'nullable', 'regex:/^\+591[67]\d{7}$/'],
        ]);

        $old = $report->only(array_keys($data));
        $report->update($data);
        Audit::log('report.updated', $report, $old, $data);

        return new PriceReportResource($report->load(['product', 'unit', 'department', 'municipality', 'user']));
    }

    public function destroy(Request $request, PriceReport $report, IndexService $indices)
    {
        $this->authorizeOwner($request, $report);

        Audit::log('report.deleted', $report, $report->only(['price', 'unit_id', 'price_type']), null);
        $report->delete();
        $indices->recomputeFor($report->load('product'));

        return response()->noContent();
    }

    private function authorizeOwner(Request $request, PriceReport $report): void
    {
        abort_unless($report->user_id === $request->user()->id, 403, 'Solo puedes modificar tus reportes.');
        abort_if(
            $report->created_at->lt(now()->subMinutes(config('agrodata.edit_window_minutes'))),
            403,
            'El tiempo de edición de este reporte ya venció.'
        );
    }
}
