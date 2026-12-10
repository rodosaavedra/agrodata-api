<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function municipalities(): HasMany
    {
        return $this->hasMany(Municipality::class);
    }
}
