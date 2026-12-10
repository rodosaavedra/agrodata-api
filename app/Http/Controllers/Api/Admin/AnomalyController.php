<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnomalyFlag;
use App\Support\Audit;
use Illuminate\Http\Request;

class AnomalyController extends Controller
{
    public function index(Request $request)
    {
        $rows = AnomalyFlag::with('user:id,name,email')->where('status', $request->query('status', 'open'))
            ->orderByDesc('id')->paginate(30);

        return ['data' => $rows->items(), 'meta' => ['total' => $rows->total()]];
    }

    public function update(Request $request, AnomalyFlag $anomaly)
    {
        $data = $request->validate(['status' => ['required', 'in:reviewed,dismissed']]);

        $anomaly->update([...$data, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        Audit::log('anomaly.'.$data['status'], $anomaly);

        return ['data' => ['status' => $anomaly->status]];
    }
}
