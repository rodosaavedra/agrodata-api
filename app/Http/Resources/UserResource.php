<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Perfil propio (privado). */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'plan' => $this->plan->value,
            'status' => $this->status,
            'participant_type' => $this->participant_type?->value,
            'department_id' => $this->department_id,
            'municipality_id' => $this->municipality_id,
            'municipality_text' => $this->municipality_text,
            'whatsapp' => $this->whatsapp,
            'company_name' => $this->company_name,
            'bio' => $this->bio,
            'verification_status' => $this->verification_status->value,
            'is_verified' => $this->isVerified(),
            'reputation_score' => $this->reputation_score,
            'reputation_level' => $this->reputation_level,
            'total_reports' => $this->total_reports,
            'show_name_public' => $this->show_name_public,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
