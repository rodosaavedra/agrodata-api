<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminAuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // Mismo mensaje para credenciales malas y para usuarios sin permiso: no revela quién es staff
        $invalid = ValidationException::withMessages(['email' => 'Credenciales inválidas.']);

        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            throw $invalid;
        }
        if (! $user->isStaff() || $user->status !== 'active') {
            throw $invalid;
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken('admin', ['admin'], now()->addHours(8))->plainTextToken;

        $request->setUserResolver(fn () => $user);
        Audit::log('admin.login', $user);

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
            ],
        ]);
    }
}
