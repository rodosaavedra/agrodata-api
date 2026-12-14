<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\PriceRangeResolver;
use Illuminate\Http\Request;

/**
 * Para agrodata-web: rango vigente que se muestra en el formulario "Registrar Precio".
 * Es solo orientativo; la validación real ocurre en POST /reports.
 * Reemplaza al archivo del paso 1 (agrega out_of_range_action y rechaza productos deshabilitados).
 */
class PriceRangeLookupController extends Controller
{
    public function active(Request $request, PriceRangeResolver $resolver)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'price_type' => ['required', 'in:compra,venta'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'date' => ['nullable', 'date'],
        ]);

        $product = Product::with('standardUnit:id,slug,name,kg_equivalent')
            ->where('is_active', true)
            ->findOrFail($data['product_id']);

        $range = $resolver->resolve($product, $data['price_type'], $data['department_id'] ?? null, $data['date'] ?? null);

        return [
            'range' => $range,
            'unit' => $product->standardUnit,
            // 'review' = el precio fuera de rango queda en revisión | 'reject' = no se acepta
            'out_of_range_action' => config('agrodata.price_range.out_of_range_action', 'review'),
        ];
    }
}
