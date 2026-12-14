<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PriceRange;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PriceRangeController extends Controller
{
    public function index(Request $request)
    {
        $q = PriceRange::query()->with(['product:id,name,slug,standard_unit_id', 'product.standardUnit:id,name', 'department:id,name']);

        if ($request->filled('product_id')) {
            $q->where('product_id', $request->integer('product_id'));
        }
        if ($request->filled('department_id')) {
            $q->where('department_id', $request->integer('department_id'));
        }
        if ($request->filled('is_active')) {
            $q->where('is_active', $request->boolean('is_active'));
        }
        // Solo los vigentes en una fecha dada
        if ($request->filled('date')) {
            $q->whereDate('valid_from', '<=', $request->date)->whereDate('valid_to', '>=', $request->date);
        }

        return $q->orderByDesc('valid_from')->paginate(min((int) $request->input('per_page', 20), 100));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->assertNoOverlap($data);

        $range = PriceRange::create($data + [
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        Audit::log('price_range.created', $range, null, $range->toArray());

        return response()->json($range->load(['product:id,name', 'department:id,name']), 201);
    }

    public function update(Request $request, PriceRange $priceRange)
    {
        $data = $this->validated($request, $priceRange);
        $merged = array_merge($priceRange->only([
            'product_id', 'department_id', 'valid_from', 'valid_to', 'is_active',
            'sale_min', 'sale_max', 'purchase_min', 'purchase_max',
        ]), $data);
        $merged['valid_from'] = (string) \Illuminate\Support\Carbon::parse($merged['valid_from'])->toDateString();
        $merged['valid_to'] = (string) \Illuminate\Support\Carbon::parse($merged['valid_to'])->toDateString();

        $this->assertPairs($merged);
        $this->assertNoOverlap($merged, $priceRange->id);

        $old = $priceRange->toArray();
        $priceRange->update($data + ['updated_by' => $request->user()->id]);

        Audit::log('price_range.updated', $priceRange, $old, $priceRange->fresh()->toArray());

        return $priceRange->load(['product:id,name', 'department:id,name']);
    }

    public function destroy(Request $request, PriceRange $priceRange)
    {
        $old = $priceRange->toArray();
        $priceRange->delete();
        Audit::log('price_range.deleted', $priceRange, $old, null);

        return response()->noContent();
    }

    private function validated(Request $request, ?PriceRange $range = null): array
    {
        $req = $range ? 'sometimes' : 'required';

        $data = $request->validate([
            'product_id' => [$req, 'exists:products,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'valid_from' => [$req, 'date'],
            'valid_to' => [$req, 'date', 'after_or_equal:valid_from'],
            'sale_min' => ['nullable', 'numeric', 'min:0'],
            'sale_max' => ['nullable', 'numeric', 'min:0'],
            'purchase_min' => ['nullable', 'numeric', 'min:0'],
            'purchase_max' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        if (! $range) {
            $this->assertPairs($data);
        }

        return $data;
    }

    /** Debe haber al menos un par (venta o compra), completo y con mínimo <= máximo. */
    private function assertPairs(array $d): void
    {
        $sale = isset($d['sale_min'], $d['sale_max']);
        $purchase = isset($d['purchase_min'], $d['purchase_max']);

        $errors = [];
        if (! $sale && ! $purchase) {
            $errors['sale_min'] = 'Define al menos un rango: venta (mín y máx) o compra (mín y máx).';
        }
        if ((isset($d['sale_min']) xor isset($d['sale_max']))) {
            $errors['sale_max'] = 'El rango de venta necesita mínimo y máximo.';
        }
        if ((isset($d['purchase_min']) xor isset($d['purchase_max']))) {
            $errors['purchase_max'] = 'El rango de compra necesita mínimo y máximo.';
        }
        if ($sale && $d['sale_min'] > $d['sale_max']) {
            $errors['sale_max'] = 'El precio máximo de venta debe ser mayor o igual al mínimo.';
        }
        if ($purchase && $d['purchase_min'] > $d['purchase_max']) {
            $errors['purchase_max'] = 'El precio máximo de compra debe ser mayor o igual al mínimo.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** Mismo producto + mismo alcance (nacional / departamento) no pueden solaparse en fechas (solo rangos activos). */
    private function assertNoOverlap(array $d, ?int $ignoreId = null): void
    {
        if (array_key_exists('is_active', $d) && $d['is_active'] === false) {
            return;
        }

        $conflict = PriceRange::query()
            ->where('product_id', $d['product_id'])
            ->where('is_active', true)
            ->when($d['department_id'] ?? null,
                fn ($q, $dep) => $q->where('department_id', $dep),
                fn ($q) => $q->whereNull('department_id'))
            ->whereDate('valid_from', '<=', $d['valid_to'])
            ->whereDate('valid_to', '>=', $d['valid_from'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->first();

        if ($conflict) {
            throw ValidationException::withMessages([
                'valid_from' => sprintf(
                    'Se solapa con el rango #%d (%s a %s) del mismo producto y alcance.',
                    $conflict->id, $conflict->valid_from->toDateString(), $conflict->valid_to->toDateString()
                ),
            ]);
        }
    }
}
