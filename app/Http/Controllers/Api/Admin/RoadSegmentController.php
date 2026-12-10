<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoadSegment;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoadSegmentController extends Controller
{
    public function store(Request $request)
    {
        $data = $this->validated($request);
        $segment = RoadSegment::create([...$data, 'slug' => Str::slug($data['name'])]);
        Audit::log('road_segment.created', $segment, null, $data);

        return response()->json(['data' => $segment], 201);
    }

    public function update(Request $request, RoadSegment $roadSegment)
    {
        $data = $this->validated($request, true);
        $old = $roadSegment->only(array_keys($data));
        $roadSegment->update($data);
        Audit::log('road_segment.updated', $roadSegment, $old, $data);

        return ['data' => $roadSegment->fresh()];
    }

    public function destroy(RoadSegment $roadSegment)
    {
        Audit::log('road_segment.deactivated', $roadSegment);
        $roadSegment->update(['is_active' => false]);

        return response()->noContent();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$req, 'string', 'max:120'],
            'department_id' => [$req, 'integer', 'exists:departments,id'],
            'geometry' => ['nullable', 'array'],
            'latitude' => ['nullable', 'numeric', 'between:-23,-9'],
            'longitude' => ['nullable', 'numeric', 'between:-70,-57'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
