<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = Product::query()->with(['standardUnit:id,slug,name', 'units:id,slug,name']);

        if ($request->filled('search')) {
            $q->where('name', 'like', '%'.$request->string('search').'%');
        }
        if ($request->filled('is_active')) {
            $q->where('is_active', $request->boolean('is_active'));
        }

        return $q->orderBy('sort_order')->orderBy('name')
            ->paginate(min((int) $request->input('per_page', 20), 100));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $product = DB::transaction(function () use ($data) {
            $product = Product::create(collect($data)->except('unit_ids')->all());
            $product->units()->sync($this->unitSync($data, $product));
            return $product;
        });

        Audit::log('product.created', $product, null, $product->toArray());

        return response()->json($product->load(['standardUnit', 'units']), 201);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        $old = $product->only(['name', 'slug', 'icon', 'standard_unit_id', 'min_price', 'max_price', 'sort_order', 'is_active']);

        DB::transaction(function () use ($product, $data) {
            $product->update(collect($data)->except('unit_ids')->all());
            if (isset($data['unit_ids'])) {
                $product->units()->sync($this->unitSync($data, $product));
            }
        });

        Audit::log('product.updated', $product, $old, $product->fresh()->only(array_keys($old)));

        return $product->load(['standardUnit', 'units']);
    }

    /** Habilitar / deshabilitar: deshabilitado no aparece en agrodata-web (los reportes históricos se conservan). */
    public function toggle(Product $product)
    {
        $old = ['is_active' => $product->is_active];
        $product->update(['is_active' => ! $product->is_active]);

        Audit::log($product->is_active ? 'product.enabled' : 'product.disabled', $product, $old, ['is_active' => $product->is_active]);

        return $product;
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $sometimes = $product ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$sometimes, 'string', 'max:50'],
            'slug' => [$sometimes, 'alpha_dash', 'max:30', Rule::unique('products', 'slug')->ignore($product?->id)],
            'icon' => ['nullable', 'string', 'max:30'],
            'standard_unit_id' => [$sometimes, 'exists:units,id'],
            'min_price' => [$sometimes, 'numeric', 'min:0'],
            'max_price' => [$sometimes, 'numeric', 'gte:min_price'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'unit_ids' => ['sometimes', 'array'],
            'unit_ids.*' => ['integer', 'exists:units,id'],
        ]);
    }

    /** La unidad estándar siempre debe estar entre las unidades permitidas. */
    private function unitSync(array $data, Product $product): array
    {
        $ids = collect($data['unit_ids'] ?? $product->units()->pluck('units.id')->all())
            ->push($product->standard_unit_id)->unique()->values();

        return $ids->mapWithKeys(fn ($id) => [$id => ['is_indexable' => true]])->all();
    }
}
