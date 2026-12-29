<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployerProfile;
use App\Models\JobApplication;
use App\Models\JobRequest;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobRequestController extends Controller
{
    public function publicIndex(Request $request): JsonResponse
    {
        $jobs = JobRequest::query()->where('status', 'approved')
            ->whereHas('employer', fn ($employer) => $employer->where('verification_status', 'verified'))
            ->when($request->string('country')->isNotEmpty(), fn ($query) => $query->where('country', strtoupper($request->string('country')->toString())))
            ->when($request->filled('q'), fn ($query) => $query->where(function ($search) use ($request): void {
                $search->where('title', 'like', '%'.$request->string('q')->toString().'%')
                    ->orWhere('description', 'like', '%'.$request->string('q')->toString().'%');
            }))
            ->latest()->paginate(20);

        return response()->json($jobs);
    }

    public function employerIndex(Request $request, AuditLogger $audit): JsonResponse
    {
        $employer = $this->employerFor($request);
        abort_unless($employer, 404, 'Employer profile not found.');
        $audit->access($request, $employer, 'View own employer workforce requests');

        return response()->json($employer->jobRequests()->latest()->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $employer = $this->employerFor($request);
        abort_unless($employer, 422, 'Complete an employer profile first.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:20000'],
            'requirements' => ['nullable', 'array'],
            'workers_needed' => ['required', 'integer', 'min:1', 'max:10000'],
            'country' => ['required', 'string', 'size:2'],
            'location' => ['nullable', 'string', 'max:255'],
            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => ['nullable', 'numeric', 'gte:salary_min'],
            'currency' => ['nullable', 'string', 'size:3'],
            'contract_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'benefits' => ['nullable', 'array'],
            'preferred_deployment_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $job = $employer->jobRequests()->create($validated + [
            'created_by' => $request->user()->id,
            'country' => strtoupper($validated['country']),
            'currency' => isset($validated['currency']) ? strtoupper($validated['currency']) : null,
            'status' => 'pending',
        ]);

        app(AuditLogger::class)->record($request, 'job_request.created', $job);

        return response()->json(['job_request' => $job], 201);
    }

    public function approve(Request $request, JobRequest $jobRequest): JsonResponse
    {
        abort_unless($jobRequest->employer()->where('verification_status', 'verified')->exists(), 422, 'Employer verification is required before approval.');
        abort_if($jobRequest->status !== 'pending', 409, 'Only pending requests can be approved.');

        $jobRequest->forceFill([
            'status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();
        app(AuditLogger::class)->record($request, 'job_request.approved', $jobRequest);

        return response()->json(['job_request' => $jobRequest]);
    }

    public function apply(Request $request, JobRequest $jobRequest, AuditLogger $audit): JsonResponse
    {
        abort_unless($jobRequest->status === 'approved', 404);
        abort_unless($jobRequest->employer()->where('verification_status', 'verified')->exists(), 404);
        $application = JobApplication::firstOrCreate([
            'job_request_id' => $jobRequest->id,
            'worker_user_id' => $request->user()->id,
        ]);
        if ($application->wasRecentlyCreated) {
            $audit->record($request, 'job_application.created', $application, ['job_request_id' => $jobRequest->id]);
        }

        return response()->json(['application' => $application], $application->wasRecentlyCreated ? 201 : 200);
    }

    public function myApplications(Request $request, AuditLogger $audit): JsonResponse
    {
        $audit->access($request, $request->user(), 'View own job applications');
        return response()->json(JobApplication::query()->where('worker_user_id', $request->user()->id)
            ->with('jobRequest:id,title,country,location,status')->latest()->paginate(20));
    }

    private function employerFor(Request $request): ?EmployerProfile
    {
        return EmployerProfile::query()->where(function ($query) use ($request): void {
            $query->where('owner_user_id', $request->user()->id)
                ->orWhereHas('staff', fn ($staff) => $staff->where('users.id', $request->user()->id));
        })->first();
    }
}
