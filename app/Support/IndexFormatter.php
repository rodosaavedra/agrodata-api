<?php

namespace App\Support;

use App\Models\PriceIndex;

class IndexFormatter
{
    public static function format(?PriceIndex $i): ?array
    {
        if (! $i) {
            return null;
        }

        return [
            'value' => $i->weighted_avg,
            'median' => $i->median,
            'min' => $i->min_price,
            'max' => $i->max_price,
            'reports' => $i->reports_count,
            'verified' => $i->verified_count,
            'confidence' => (int) $i->confidence,
            'confidence_level' => Confidence::label((int) $i->confidence),
            'change_daily' => $i->change_daily,
            'change_weekly' => $i->change_weekly,
            'date' => $i->date->toDateString(),
        ];
    }
}
