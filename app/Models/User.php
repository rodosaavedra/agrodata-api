<?php

namespace App\Models;

use App\Enums\ParticipantType;
use App\Enums\UserPlan;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Services\ReputationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // Campos sensibles que nunca se asignan masivamente
    protected $guarded = [
        'id', 'role', 'plan', 'status', 'verification_status', 'verified_at', 'verified_by',
        'reputation_score', 'total_reports', 'consent_accepted_at', 'google_id', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'plan' => UserPlan::class,
            'participant_type' => ParticipantType::class,
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
            'consent_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
            'show_name_public' => 'boolean',
        ];
    }

    public function isVerified(): bool
    {
        return $this->verification_status === VerificationStatus::Verified;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [UserRole::Admin, UserRole::Moderator], true);
    }

    public function getReputationLevelAttribute(): string
    {
        return app(ReputationService::class)->levelFor($this);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function priceReports(): HasMany
    {
        return $this->hasMany(PriceReport::class);
    }

    public function solicitudesProductos(): HasMany
    {
        return $this->hasMany(
            SolicitudProductoUsuario::class,
            'user_id'
        );
    }
}
