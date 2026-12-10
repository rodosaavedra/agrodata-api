<?php

namespace App\Http\Controllers\Api;

use App\Enums\ParticipantType;
use App\Enums\PriceType;
use App\Enums\RoadReason;
use App\Enums\RoadStatus;
use App\Enums\ValidationType;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index()
    {
        $products = Product::with(['standardUnit', 'units'])->where('is_active', true)->orderBy('sort_order')->get()
            ->map(fn ($p) => [
                'slug' => $p->slug,
                'name' => $p->name,
                'icon' => $p->icon,
                'standard_unit' => $p->standardUnit->slug,
                'min_price' => $p->min_price,
                'max_price' => $p->max_price,
                'units' => $p->units->map(fn ($u) => [
                    'slug' => $u->slug, 'name' => $u->name, 'is_indexable' => (bool) $u->pivot->is_indexable,
                ])->values(),
            ]);

        return ['data' => [
            'products' => $products,
            'departments' => Department::orderBy('id')->get(['id', 'code', 'name', 'slug']),
            'participant_types' => ParticipantType::values(),
            'price_types' => PriceType::values(),
            'road_statuses' => RoadStatus::values(),
            'road_reasons' => RoadReason::values(),
            'validation_types' => ValidationType::values(),
        ]];
    }

    public function municipalities(Request $request)
    {
        $request->validate(['department_id' => ['required', 'integer', 'exists:departments,id']]);

        return ['data' => Municipality::where('department_id', $request->integer('department_id'))
            ->orderBy('name')->get(['id', 'name', 'slug'])];
    }
}
