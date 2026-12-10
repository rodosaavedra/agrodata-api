<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Perfil público: respeta la privacidad elegida por el usuario. */
class UserPublicResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $name = $this->show_name_public
            ? $this->name
            : collect(explode(' ', $this->name))->map(fn ($p) => mb_substr($p, 0, 1).'.')->implode(' ');

        return [
            'id' => $this->id,
            'name' => $name,
            'participant_type' => $this->participant_type?->value,
            'company_name' => $this->company_name,
            'department' => $this->department?->name,
            'municipality' => $this->municipality?->name ?? $this->municipality_text,
            'bio' => $this->bio,
            'is_verified' => $this->isVerified(),
            'reputation_score' => $this->reputation_score,
            'reputation_level' => $this->reputation_level,
            'total_reports' => $this->total_reports,
            'member_since' => $this->created_at?->toDateString(),
        ];
    }
}
