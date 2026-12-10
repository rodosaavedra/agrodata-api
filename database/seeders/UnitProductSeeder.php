<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitProductSeeder extends Seeder
{
    public function run(): void
    {
        // CONFIRMAR con el sector: equivalencias en kg (quintal 46, arroba 11,5) y rangos de precio.
        // Todo es editable desde la base de datos.
        $units = [
            ['tonelada', 'Tonelada', 1000], ['quintal', 'Quintal', 46], ['arroba', 'Arroba', 11.5],
            ['kilo', 'Kilo', 1], ['cabeza', 'Cabeza', null], ['unidad', 'Unidad', null],
        ];
        foreach ($units as [$slug, $name, $kg]) {
            Unit::updateOrCreate(['slug' => $slug], ['name' => $name, 'kg_equivalent' => $kg]);
        }

        $cereal = ['tonelada' => true, 'quintal' => true, 'arroba' => true, 'kilo' => true];

        // slug, nombre, icono (clave para el frontend), unidad estándar, mín, máx, unidades permitidas
        $products = [
            ['soya', 'Soya', 'bean', 'tonelada', 1500, 4500, $cereal],
            ['maiz', 'Maíz', 'corn', 'tonelada', 800, 2500, $cereal],
            ['sorgo', 'Sorgo', 'wheat', 'tonelada', 700, 2000, $cereal],
            ['expeller', 'Expeller', 'cog', 'tonelada', 1200, 3500, $cereal],
            ['cascarilla', 'Cascarilla', 'package', 'tonelada', 200, 1200, $cereal],
            ['ganado_bovino', 'Ganado Bovino', 'beef', 'arroba', 150, 600, ['arroba' => true, 'kilo' => true, 'cabeza' => false]],
            ['porcino', 'Porcino', 'piggy', 'kilo', 12, 35, ['kilo' => true, 'arroba' => true, 'cabeza' => false]],
            ['avicola', 'Avícola', 'drumstick', 'kilo', 8, 25, ['kilo' => true, 'unidad' => false]],
        ];

        foreach ($products as $i => [$slug, $name, $icon, $standard, $min, $max, $allowed]) {
            $product = Product::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'icon' => $icon,
                'standard_unit_id' => Unit::where('slug', $standard)->value('id'),
                'min_price' => $min,
                'max_price' => $max,
                'sort_order' => $i + 1,
                'is_active' => true,
            ]);

            $sync = [];
            foreach ($allowed as $unitSlug => $indexable) {
                $sync[Unit::where('slug', $unitSlug)->value('id')] = ['is_indexable' => $indexable];
            }
            $product->units()->sync($sync);
        }
    }
}
