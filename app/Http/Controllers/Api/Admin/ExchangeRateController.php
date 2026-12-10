<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRate;
use App\Support\Audit;
use Illuminate\Http\Request;

class ExchangeRateController extends Controller
{
    /** Carga manual de indicadores. Siempre exige la fuente. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:oficial,paralelo,ufv,soya_chicago'],
            'value' => ['required', 'numeric', 'gt:0'],
            'source' => ['required', 'string', 'max:100'],
        ]);

        $rate = ExchangeRate::create([...$data, 'is_manual' => true, 'fetched_at' => now()]);
        Audit::log('exchange_rate.created', $rate, null, $data);

        return response()->json(['data' => ['id' => $rate->id]], 201);
    }
}
