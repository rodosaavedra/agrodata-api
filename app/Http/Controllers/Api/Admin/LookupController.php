<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Unit;

/** Listas para los selectores del panel admin (unidades y departamentos). */
class LookupController extends Controller
{
    public function index()
    {
        return [
            'units' => Unit::orderBy('name')->get(['id', 'slug', 'name', 'kg_equivalent']),
            'departments' => Department::orderBy('name')->get(['id', 'code', 'name']),
        ];
    }
}
