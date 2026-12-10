<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PriceReportResource;
use App\Models\PriceIndex;
use App\Models\PriceReport;
use App\Models\Product;
use App\Support\IndexFormatter;
use Illuminate\Http\Request;

class MarketController extends Controller
{
    /** Tarjetas de Mercados y ticker. Filtros: ?participant=productor | ?department_id=1 */
    public function index(Request $request)
    {
        [$scopeType, $scopeValue] = $this->scope($request);
        $since = now()->subDays(config('agrodata.index.window_days'))->toDateString();

        $products = Product::with('standardUnit')->where('is_active', true)->orderBy('sort_order')->get();

        $rows = PriceIndex::where('scope_type', $scopeType)->where('scope_value', $scopeValue)
            ->where('date', '>=', $since)->orderByDesc('date')->get()->groupBy('product_id');

        $data = $products->map(function (Product $p) use ($rows) {
            $r = $rows->get($p->id, collect());

            return [
                'slug' => $p->slug,
                'name' => $p->name,
                'icon' => $p->icon,
                'unit' => $p->standardUnit->slug,
                'general' => IndexFormatter::format($r->firstWhere('price_type', 'general')),
                'compra' => IndexFormatter::format($r->firstWhere('price_type', 'compra')),
                'venta' => IndexFormatter::format($r->firstWhere('price_type', 'venta')),
            ];
        });

        return [
            'data' => $data,
            'meta' => [
                'total_reports' => PriceReport::where('status', 'active')->count(),
                'reports_today' => PriceReport::where('status', 'active')->whereDate('created_at', today())->count(),
                'updated_at' => now()->toIso8601String(),
            ],
        ];
    }

    public function show(Product $product, Request $request)
    {
        [$scopeType, $scopeValue] = $this->scope($request);
        $since = now()->subDays(config('agrodata.index.window_days'))->toDateString();

        $latest = fn (string $type) => PriceIndex::where([
            'product_id' => $product->id, 'price_type' => $type, 'scope_type' => $scopeType, 'scope_value' => $scopeValue,
        ])->where('date', '>=', $since)->orderByDesc('date')->first();

        $byParticipant = PriceReport::where('product_id', $product->id)->where('status', 'active')
            ->selectRaw('participant_type, count(*) as total')->groupBy('participant_type')->pluck('total', 'participant_type');

        return ['data' => [
            'slug' => $product->slug,
            'name' => $product->name,
            'icon' => $product->icon,
            'unit' => $product->standardUnit->slug,
            'general' => IndexFormatter::format($latest('general')),
            'compra' => IndexFormatter::format($latest('compra')),
            'venta' => IndexFormatter::format($latest('venta')),
            'reports_by_participant' => $byParticipant,
        ]];
    }

    /** Serie para el gráfico: ordenada por fecha, sin puntos inventados. ?range=7|30|90&price_type=compra */
    public function trend(Product $product, Request $request)
    {
        [$scopeType, $scopeValue] = $this->scope($request);
        $range = in_array((int) $request->query('range', 30), [7, 30, 90], true) ? (int) $request->query('range', 30) : 30;
        $type = in_array($request->query('price_type'), ['compra', 'venta'], true) ? $request->query('price_type') : 'general';

        $rows = PriceIndex::where([
            'product_id' => $product->id, 'price_type' => $type, 'scope_type' => $scopeType, 'scope_value' => $scopeValue,
        ])->where('date', '>=', now()->subDays($range)->toDateString())->orderBy('date')->get();

        return ['data' => $rows->map(fn ($i) => [
            'date' => $i->date->toDateString(),
            'value' => $i->weighted_avg,
            'min' => $i->min_price,
            'max' => $i->max_price,
            'reports' => $i->reports_count,
        ])->values()];
    }

    /** Reportes recientes del producto. Filtros: participant, price_type, department_id */
    public function reports(Product $product, Request $request)
    {
        $query = PriceReport::with(['product', 'unit', 'department', 'municipality', 'user'])
            ->where('product_id', $product->id)->where('status', 'active');

        if ($request->filled('participant')) {
            $query->where('participant_type', $request->query('participant'));
        }
        if (in_array($request->query('price_type'), ['compra', 'venta'], true)) {
            $query->where('price_type', $request->query('price_type'));
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        return PriceReportResource::collection($query->latest()->paginate(min(100, $request->integer('per_page', 20) ?: 20)));
    }

    private function scope(Request $request): array
    {
        if ($request->filled('participant')) {
            return ['participant', (string) $request->query('participant')];
        }
        if ($request->filled('department_id')) {
            return ['department', (string) $request->integer('department_id')];
        }

        return ['national', 'all'];
    }
}
