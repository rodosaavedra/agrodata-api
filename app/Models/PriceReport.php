<?php

namespace App\Models;

use App\Enums\ParticipantType;
use App\Enums\PriceType;
use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PriceReport extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'price_normalized' => 'float',
            'quantity' => 'float',
            'weight' => 'float',
            'price_type' => PriceType::class,
            'status' => ReportStatus::class,
            'participant_type' => ParticipantType::class,
            'is_outlier' => 'boolean',
            'reporter_verified' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function validations(): HasMany
    {
        return $this->hasMany(ReportValidation::class);
    }
}
