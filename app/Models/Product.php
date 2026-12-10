<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['min_price' => 'float', 'max_price' => 'float', 'is_active' => 'boolean'];
    }

    public function standardUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'standard_unit_id');
    }

    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'product_units')->withPivot('is_indexable');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(PriceReport::class);
    }
}
