<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PriceReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->user;

        return [
            'id' => $this->id,
            'product' => ['slug' => $this->product->slug, 'name' => $this->product->name],
            'price' => $this->price,
            'unit' => $this->unit->slug,
            'price_normalized' => $this->price_normalized,
            'price_type' => $this->price_type->value,
            'department' => $this->department?->name,
            'municipality' => $this->municipality?->name ?? $this->municipality_text,
            'participant_type' => $this->participant_type->value,
            'quantity' => $this->quantity,
            'comment' => $this->comment,
            'whatsapp' => $this->whatsapp,
            'status' => $this->status->value,
            'is_outlier' => $this->is_outlier,
            'is_verified' => $this->reporter_verified,
            'validations' => [
                'confirm' => $this->validations_confirm,
                'similar' => $this->validations_similar,
                'disagree' => $this->validations_disagree,
            ],
            'reporter' => $user ? [
                'id' => $user->id,
                'name' => $user->show_name_public
                    ? $user->name
                    : collect(explode(' ', $user->name))->map(fn ($p) => mb_substr($p, 0, 1).'.')->implode(' '),
                'company_name' => $user->company_name,
                'is_verified' => $user->isVerified(),
                'reputation_score' => $user->reputation_score,
                'reputation_level' => $user->reputation_level,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
