<?php

namespace App\Http\Controllers\Api;

use App\Enums\ParticipantType;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserPublicResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function me(Request $request)
    {
        return ['data' => new UserResource($request->user())];
    }

    public function update(Request $request)
    {
        $request->merge(['whatsapp' => Phone::normalize($request->input('whatsapp')) ?? $request->input('whatsapp')]);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'participant_type' => ['sometimes', Rule::enum(ParticipantType::class)],
            'department_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'municipality_id' => ['sometimes', 'nullable', 'integer', 'exists:municipalities,id'],
            'municipality_text' => ['sometimes', 'nullable', 'string', 'max:100'],
            'whatsapp' => ['sometimes', 'nullable', 'regex:/^\+591[67]\d{7}$/'],
            'company_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:500'],
            'show_name_public' => ['sometimes', 'boolean'],
        ]);

        $request->user()->update($data);

        return ['data' => new UserResource($request->user()->fresh())];
    }

    public function show(User $user)
    {
        abort_unless($user->status === 'active', 404);

        return ['data' => new UserPublicResource($user->load(['department', 'municipality']))];
    }

    public function ranking()
    {
        $users = User::with('department')->where('status', 'active')->where('total_reports', '>', 0)
            ->orderByDesc('reputation_score')->orderByDesc('total_reports')->limit(20)->get();

        return ['data' => UserPublicResource::collection($users)];
    }
}
