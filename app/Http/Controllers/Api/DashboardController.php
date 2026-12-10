<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PriceReport;
use App\Models\RoadSegmentStatus;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary()
    {
        $since = now()->subDays(7);

        $topProducts = PriceReport::join('products', 'products.id', '=', 'price_reports.product_id')
            ->where('price_reports.status', 'active')->where('price_reports.created_at', '>=', $since)
            ->groupBy('products.slug', 'products.name')
            ->select('products.slug', 'products.name', DB::raw('count(*) as reports'))
            ->orderByDesc('reports')->limit(5)->get();

        $topRegions = PriceReport::join('departments', 'departments.id', '=', 'price_reports.department_id')
            ->where('price_reports.status', 'active')->where('price_reports.created_at', '>=', $since)
            ->groupBy('departments.id', 'departments.name')
            ->select('departments.id', 'departments.name', DB::raw('count(*) as reports'))
            ->orderByDesc('reports')->limit(5)->get();

        $roads = RoadSegmentStatus::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return ['data' => [
            'reports_7d' => PriceReport::where('status', 'active')->where('created_at', '>=', $since)->count(),
            'reports_today' => PriceReport::where('status', 'active')->whereDate('created_at', today())->count(),
            'top_products' => $topProducts,
            'top_regions' => $topRegions,
            'roads' => [
                'expedita' => (int) ($roads['expedita'] ?? 0),
                'precaucion' => (int) ($roads['precaucion'] ?? 0),
                'bloqueada' => (int) ($roads['bloqueada'] ?? 0),
            ],
        ]];
    }
}
