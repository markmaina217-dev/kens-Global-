<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CandidateProfileController extends Controller
{
    public function show(Request $request, AuditLogger $audit): JsonResponse
    {
        $profile = $request->user()->workerProfile()->firstOrCreate();
        $audit->access($request, $profile, 'View own candidate profile');

        return response()->json([
            'user' => $request->user()->only(['id', 'name', 'email']),
            'profile' => $profile,
            'completion_percent' => $profile->completion_percent,
        ]);
    }

    public function update(Request $request, AuditLogger $audit): JsonResponse
    {
        $validated = $request->validate([
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
            'nationality' => ['sometimes', 'nullable', 'string', 'max:100'],
            'country_of_residence' => ['sometimes', 'nullable', 'string', 'size:2'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'next_of_kin_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'next_of_kin_phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'passport_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'passport_expires_at' => ['sometimes', 'nullable', 'date', 'after:today'],
            'education' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'skills' => ['sometimes', 'array', 'max:100'],
            'skills.*' => ['string', 'max:100'],
            'experience' => ['sometimes', 'array', 'max:50'],
            'languages' => ['sometimes', 'array', 'max:50'],
            'languages.*' => ['string', 'max:80'],
        ]);

        $profile = $request->user()->workerProfile()->firstOrCreate();
        $profile->fill($validated);
        $profile->completion_percent = $this->completionPercent($profile->toArray());
        $profile->status = $profile->completion_percent === 100 ? 'profile_completed' : 'registered';
        $profile->save();
        $audit->record($request, 'candidate.profile_updated', $profile, ['fields' => array_keys($validated)]);

        return response()->json(['profile' => $profile]);
    }

    /** @param array<string, mixed> $data */
    private function completionPercent(array $data): int
    {
        $fields = ['date_of_birth', 'nationality', 'country_of_residence', 'phone', 'education', 'skills', 'experience', 'languages'];
        $complete = collect($fields)->filter(fn (string $field): bool => filled($data[$field] ?? null))->count();

        return (int) round(($complete / count($fields)) * 100);
    }
}
