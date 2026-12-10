<?php

namespace App\Http\Controllers\Api;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\VerificationRequest;
use Illuminate\Http\Request;

class VerificationRequestController extends Controller
{
    public function store(Request $request)
    {
        $user = $request->user();

        abort_if($user->isVerified(), 422, 'Tu cuenta ya está verificada.');
        abort_if(
            VerificationRequest::where('user_id', $user->id)->where('status', 'pending')->exists(),
            422,
            'Ya tienes una solicitud pendiente.'
        );

        $data = $request->validate([
            'type' => ['required', 'in:persona,empresa'],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $req = VerificationRequest::create([
            'user_id' => $user->id,
            'type' => $data['type'],
            'notes' => $data['notes'] ?? null,
            'document_path' => $request->file('document')->store('verifications'), // disco privado
        ]);

        $user->forceFill(['verification_status' => VerificationStatus::Pending])->save();

        return response()->json(['data' => ['id' => $req->id, 'status' => 'pending']], 201);
    }
}
