<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoadSegmentStatus extends Model
{
    public $timestamps = false;

    protected $table = 'road_segment_status';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fuel_available' => 'boolean', 'last_report_at' => 'datetime', 'computed_at' => 'datetime'];
    }
}
