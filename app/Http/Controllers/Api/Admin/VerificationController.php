<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\VerificationRequest;
use App\Services\ReputationService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VerificationController extends Controller
{
    public function index(Request $request)
    {
        $rows = VerificationRequest::with('user:id,name,email,company_name,participant_type')
            ->where('status', $request->query('status', 'pending'))->latest()->paginate(30);

        return ['data' => $rows->items(), 'meta' => ['total' => $rows->total()]];
    }

    /** Descarga privada del documento de verificación. */
    public function document(VerificationRequest $verification)
    {
        abort_unless($verification->document_path && Storage::exists($verification->document_path), 404);

        return Storage::download($verification->document_path);
    }

    public function update(Request $request, VerificationRequest $verification, ReputationService $reputation)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        abort_unless($verification->status === 'pending', 422, 'La solicitud ya fue revisada.');

        $user = $verification->user;
        $approved = $data['action'] === 'approve';

        $verification->update([
            'status' => $approved ? 'approved' : 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_notes' => $data['notes'] ?? null,
        ]);

        $user->forceFill([
            'verification_status' => $approved ? VerificationStatus::Verified : VerificationStatus::Rejected,
            'verified_at' => $approved ? now() : null,
            'verified_by' => $approved ? $request->user()->id : null,
        ])->save();

        if ($approved) {
            $reputation->award($user, 'verified', $verification);
            $reputation->refreshWeights($user);
        }

        Audit::log('verification.'.$data['action'], $user, null, ['request_id' => $verification->id]);

        return ['data' => ['status' => $verification->status]];
    }
}
