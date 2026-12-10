<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@agrodata.local');

        if (User::where('email', $email)->exists()) {
            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::random(16);

        $admin = User::create(['name' => 'Administrador', 'email' => $email, 'password' => $password]);
        $admin->forceFill([
            'role' => UserRole::Admin,
            'verification_status' => VerificationStatus::Verified,
            'verified_at' => now(),
            'consent_accepted_at' => now(),
        ])->save();

        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Admin creado: {$email} / {$password}  (cámbiala al ingresar)");
        }
    }
}
