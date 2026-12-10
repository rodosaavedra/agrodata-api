<?php

namespace App\Services;

use App\Models\PriceReport;
use App\Models\ReputationEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ReputationService
{
    public function levelFor(User $user): string
    {
        if (! $user->isVerified()) {
            return 'nuevo';
        }

        if ($user->company_name) {
            return 'empresa';
        }

        $cfg = config('agrodata.historical');
        $days = $user->created_at ? abs($user->created_at->diffInDays(now())) : 0;

        if ($user->reputation_score >= $cfg['min_score'] && $days >= $cfg['min_account_days']) {
            return 'historico';
        }

        return 'verificado';
    }

    public function baseWeight(User $user): float
    {
        $weights = config('agrodata.weights');

        return (float) match ($this->levelFor($user)) {
            'empresa' => $weights['company'],
            'historico' => $weights['historical'],
            'verificado' => $weights['verified'],
            default => $weights['new'],
        };
    }

    public function award(User $user, string $event, ?Model $reference = null): void
    {
        $points = (int) config("agrodata.reputation.$event", 0);

        ReputationEvent::create([
            'user_id' => $user->id,
            'event' => $event,
            'points' => $points,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
        ]);

        $user->forceFill(['reputation_score' => max(0, $user->reputation_score + $points)]);

        if ($event === 'report_created') {
            $user->total_reports++;
        }

        $user->save();
    }

    /** Recalcula el peso de los reportes recientes (p. ej. al verificar al usuario). */
    public function refreshWeights(User $user): void
    {
        PriceReport::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(config('agrodata.index.window_days')))
            ->update(['weight' => $this->baseWeight($user), 'reporter_verified' => $user->isVerified()]);
    }
}
