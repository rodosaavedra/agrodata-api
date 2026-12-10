<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RoadSegment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['geometry' => 'array', 'is_active' => 'boolean'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function status(): HasOne
    {
        return $this->hasOne(RoadSegmentStatus::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(RoadReport::class);
    }
}
