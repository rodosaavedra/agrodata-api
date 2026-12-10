<?php

namespace App\Models;

use App\Enums\ValidationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportValidation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['type' => ValidationType::class];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(PriceReport::class, 'price_report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
