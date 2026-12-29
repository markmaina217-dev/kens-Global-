<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployerProfile;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployerProfileController extends Controller
{
    public function show(Request $request, AuditLogger $audit): JsonResponse
    {
        $profile = $this->profileFor($request);
        if ($profile) $audit->access($request, $profile, 'View authorized employer profile');

        return $profile
            ? response()->json(['profile' => $profile->load('staff:id,name,email')])
            : response()->json(['profile' => null]);
    }

    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        abort_if($this->profileFor($request), 409, 'An employer profile already exists for this account.');
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:100', 'unique:employer_profiles,registration_number'],
            'country' => ['required', 'string', 'size:2'],
            'address' => ['nullable', 'string', 'max:500'],
            'website' => ['nullable', 'url', 'max:255'],
            'industry' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:10000'],
        ]);

        $profile = EmployerProfile::create($validated + ['owner_user_id' => $request->user()->id]);
        $audit->record($request, 'employer.profile_created', $profile, ['country' => $profile->country]);

        return response()->json(['profile' => $profile], 201);
    }

    public function update(Request $request, AuditLogger $audit): JsonResponse
    {
        $profile = $this->profileFor($request);
        abort_unless($profile, 404);
        abort_unless($profile->owner_user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'company_name' => ['sometimes', 'string', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'website' => ['sometimes', 'nullable', 'url', 'max:255'],
            'industry' => ['sometimes', 'nullable', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ]);

        $profile->fill($validated)->save();
        $audit->record($request, 'employer.profile_updated', $profile, ['fields' => array_keys($validated)]);

        return response()->json(['profile' => $profile]);
    }

    private function profileFor(Request $request): ?EmployerProfile
    {
        return EmployerProfile::query()->where(function ($query) use ($request): void {
            $query->where('owner_user_id', $request->user()->id)
                ->orWhereHas('staff', fn ($staff) => $staff->where('users.id', $request->user()->id));
        })->first();
    }
}
