<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeatherSnapshot extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['forecast' => 'array', 'fetched_at' => 'datetime', 'temperature' => 'float', 'wind_kmh' => 'float'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
