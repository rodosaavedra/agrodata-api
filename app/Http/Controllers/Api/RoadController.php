<?php

namespace App\Http\Controllers\Api;

use App\Enums\RoadReason;
use App\Enums\RoadStatus;
use App\Http\Controllers\Controller;
use App\Models\RoadReport;
use App\Models\RoadSegment;
use App\Services\ReputationService;
use App\Services\RoadStatusService;
use App\Support\Confidence;
use App\Support\RequestMeta;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoadController extends Controller
{
    /** Tramos con su estado calculado. ?department_id= & ?status= & ?with_geometry=1 */
    public function segments(Request $request)
    {
        $query = RoadSegment::with(['status', 'department'])->where('is_active', true);

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        $segments = $query->orderBy('name')->get();

        if ($request->filled('status')) {
            $segments = $segments->filter(fn ($s) => ($s->status?->status ?? 'sin_datos') === $request->query('status'));
        }

        return ['data' => $segments->values()->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'department' => $s->department->name,
            'latitude' => $s->latitude,
            'longitude' => $s->longitude,
            'geometry' => $request->boolean('with_geometry') ? $s->geometry : null,
            'status' => $s->status?->status ?? 'sin_datos',
            'reason' => $s->status?->reason,
            'reports_count' => $s->status?->reports_count ?? 0,
            'confidence' => $s->status?->confidence ?? 0,
            'confidence_level' => Confidence::label($s->status?->confidence ?? 0),
            'fuel_available' => $s->status?->fuel_available,
            'avg_wait_minutes' => $s->status?->avg_wait_minutes,
            'last_report_at' => $s->status?->last_report_at?->toIso8601String(),
        ])];
    }

    /** Reportes comunitarios vigentes. */
    public function index(Request $request)
    {
        $query = RoadReport::with(['user', 'department'])->where('expires_at', '>', now());

        if ($request->filled('road_segment_id')) {
            $query->where('road_segment_id', $request->integer('road_segment_id'));
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        return ['data' => $query->latest()->limit(100)->get()->map(fn ($r) => [
            'id' => $r->id,
            'route_name' => $r->route_name,
            'department' => $r->department->name,
            'status' => $r->status->value,
            'reason' => $r->reason->value,
            'comment' => $r->comment,
            'fuel_available' => $r->fuel_available,
            'wait_time_minutes' => $r->wait_time_minutes,
            'latitude' => $r->latitude,
            'longitude' => $r->longitude,
            'reporter' => $r->user->show_name_public ? $r->user->name : 'Anónimo',
            'is_verified' => $r->user->isVerified(),
            'created_at' => $r->created_at->toIso8601String(),
        ])];
    }

    public function store(Request $request, ReputationService $reputation, RoadStatusService $roads)
    {
        $data = $request->validate([
            'road_segment_id' => ['nullable', 'integer', 'exists:road_segments,id'],
            'route_name' => ['required_without:road_segment_id', 'nullable', 'string', 'max:120'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'status' => ['required', Rule::enum(RoadStatus::class)],
            'reason' => ['nullable', Rule::enum(RoadReason::class)],
            'comment' => ['nullable', 'string', 'max:500'],
            'fuel_available' => ['nullable', 'boolean'],
            'wait_time_minutes' => ['nullable', 'integer', 'min:0', 'max:2880'],
            'latitude' => ['nullable', 'numeric', 'between:-23,-9'],
            'longitude' => ['nullable', 'numeric', 'between:-70,-57'],
        ]);

        $segment = isset($data['road_segment_id']) ? RoadSegment::find($data['road_segment_id']) : null;

        $report = RoadReport::create([
            ...$data,
            'route_name' => $segment?->name ?? $data['route_name'],
            'reason' => $data['reason'] ?? 'normal',
            'user_id' => $request->user()->id,
            'weight' => $reputation->baseWeight($request->user()),
            'expires_at' => now()->addHours(config('agrodata.road.report_ttl_hours')),
            'ip_hash' => RequestMeta::from($request)['ip_hash'],
        ]);

        if ($segment) {
            $roads->computeSegment($segment);
        }

        return response()->json(['data' => ['id' => $report->id]], 201);
    }
}
