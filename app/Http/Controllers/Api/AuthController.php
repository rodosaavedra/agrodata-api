<?php

namespace App\Http\Controllers\Api;

use App\Enums\ParticipantType;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $request->merge(['whatsapp' => Phone::normalize($request->input('whatsapp')) ?? $request->input('whatsapp')]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'participant_type' => ['required', Rule::enum(ParticipantType::class)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'municipality_id' => ['nullable', 'integer', 'exists:municipalities,id'],
            'municipality_text' => ['nullable', 'string', 'max:100'],
            'whatsapp' => ['nullable', 'regex:/^\+591[67]\d{7}$/'],
            'company_name' => ['nullable', 'string', 'max:120'],
            'consent' => ['accepted'],
        ]);

        unset($data['consent']);

        $user = User::create($data);
        $user->forceFill(['consent_accepted_at' => now()])->save();

        return $this->respondWithToken($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Credenciales incorrectas.']);
        }

        return $this->respondWithToken($user);
    }

    /** Login con Google: el frontend envía el access_token obtenido con Google Identity Services. */
    public function google(Request $request): JsonResponse
    {
        $request->validate(['access_token' => ['required', 'string']]);

        $google = Socialite::driver('google')->stateless()->userFromToken($request->input('access_token'));

        $user = User::where('google_id', $google->getId())->orWhere('email', $google->getEmail())->first();

        if (! $user) {
            if (! $request->boolean('consent')) {
                return response()->json([
                    'message' => 'Debes aceptar los términos para crear tu cuenta.',
                    'code' => 'consent_required',
                ], 422);
            }

            $user = User::create([
                'name' => $google->getName() ?: $google->getEmail(),
                'email' => $google->getEmail(),
                'password' => Str::random(40),
            ]);
            $user->forceFill(['consent_accepted_at' => now(), 'email_verified_at' => now()]);
        }

        $user->forceFill(['google_id' => $google->getId()])->save();

        return $this->respondWithToken($user);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($request->only('email'));

        // Respuesta neutra para no revelar qué correos existen
        return response()->json(['message' => 'Si el correo existe, enviamos las instrucciones.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password])->save();
            $user->tokens()->delete();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => 'Contraseña actualizada.']);
    }

    private function respondWithToken(User $user, int $status = 200): JsonResponse
    {
        // Un usuario recién creado no trae los valores por defecto de la BD (status, role, etc.)
        $user->refresh();
        if ($user->status !== 'active') {
            abort(403, 'Tu cuenta está suspendida.');
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'data' => [
                'token' => $user->createToken('web')->plainTextToken,
                'user' => new UserResource($user),
            ],
        ], $status);
    }
}
