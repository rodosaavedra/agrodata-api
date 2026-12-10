<?php

namespace App\Models;

use App\Enums\RoadReason;
use App\Enums\RoadStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoadReport extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => RoadStatus::class,
            'reason' => RoadReason::class,
            'fuel_available' => 'boolean',
            'weight' => 'float',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function segment(): BelongsTo
    {
        return $this->belongsTo(RoadSegment::class, 'road_segment_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
