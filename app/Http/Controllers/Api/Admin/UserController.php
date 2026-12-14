<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private const COLUMNS = [
        'id', 'name', 'email', 'role', 'plan', 'status', 'participant_type', 'department_id',
        'whatsapp', 'company_name', 'verification_status', 'reputation_score', 'total_reports',
        'last_login_at', 'created_at', 'blocked_at', 'blocked_reason',
    ];

    public function index(Request $request)
    {
        $q = User::query()->select(self::COLUMNS)->with('department:id,name');

        if ($search = trim((string) $request->input('search'))) {
            $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('whatsapp', 'like', "%{$search}%")
                ->orWhere('company_name', 'like', "%{$search}%"));
        }

        foreach (['role', 'status', 'verification_status', 'participant_type', 'department_id'] as $filter) {
            if ($request->filled($filter)) {
                $q->where($filter, $request->input($filter));
            }
        }

        return $q->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(min((int) $request->input('per_page', 20), 100));
    }

    public function block(Request $request, User $user)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:200']]);

        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['reason' => 'No puedes bloquearte a ti mismo.']);
        }
        if ($user->role === UserRole::Admin) {
            throw ValidationException::withMessages(['reason' => 'No se puede bloquear a un administrador.']);
        }
        if ($user->status === 'blocked') {
            throw ValidationException::withMessages(['reason' => 'El usuario ya está bloqueado.']);
        }

        $old = $user->only(['status', 'blocked_at', 'blocked_reason']);

        DB::transaction(function () use ($user, $data, $request) {
            $user->forceFill([
                'status' => 'blocked',
                'blocked_at' => now(),
                'blocked_reason' => $data['reason'],
                'blocked_by' => $request->user()->id,
            ])->save();

            // Cierra todas sus sesiones abiertas (tokens de Sanctum)
            $user->tokens()->delete();
        });

        Audit::log('user.blocked', $user, $old, $user->only(['status', 'blocked_at', 'blocked_reason']));

        return $this->present($user);
    }

    public function unblock(Request $request, User $user)
    {
        if ($user->status !== 'blocked') {
            throw ValidationException::withMessages(['reason' => 'El usuario no está bloqueado.']);
        }

        $old = $user->only(['status', 'blocked_at', 'blocked_reason']);

        $user->forceFill(['status' => 'active', 'blocked_at' => null, 'blocked_reason' => null, 'blocked_by' => null])->save();

        Audit::log('user.unblocked', $user, $old, $user->only(['status']));

        return $this->present($user);
    }

    private function present(User $user): array
    {
        return $user->fresh()->load('department:id,name')->only([...self::COLUMNS, 'department']);
    }
}
