<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRate;

class ExchangeRateController extends Controller
{
    /** Último valor por tipo, siempre con fuente y hora. */
    public function index()
    {
        $data = collect(['oficial', 'paralelo', 'ufv', 'soya_chicago'])->mapWithKeys(function ($type) {
            $r = ExchangeRate::where('type', $type)->latest('fetched_at')->first();

            return [$type => $r ? [
                'value' => $r->value,
                'source' => $r->source,
                'is_manual' => $r->is_manual,
                'fetched_at' => $r->fetched_at->toIso8601String(),
            ] : null];
        });

        return ['data' => $data];
    }
}
