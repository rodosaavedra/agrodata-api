<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\Unit;

class LookupController extends Controller
{
    public function index()
    {
        return [
            'units' => Unit::orderBy('name')
                ->get(['id', 'slug', 'name', 'kg_equivalent']),

            'departments' => Department::orderBy('name')
                ->get(['id', 'code', 'name']),

            'municipalities' => Municipality::orderBy('name')
                ->get(['id', 'department_id', 'name']),
        ];
    }
}
