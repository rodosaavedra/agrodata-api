<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /** Filtros: ?action=report.&user_id=&auditable_type=&auditable_id= */
    public function index(Request $request)
    {
        $query = AuditLog::with('user:id,name,email')->orderByDesc('id');

        if ($request->filled('action')) {
            $query->where('action', 'like', $request->query('action').'%');
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }
        if ($request->filled('auditable_id')) {
            $query->where('auditable_id', $request->integer('auditable_id'));
        }

        $rows = $query->paginate(50);

        return ['data' => $rows->items(), 'meta' => ['total' => $rows->total()]];
    }
}
