<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmploymentOffer;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecruitmentController extends Controller
{
    public function applications(Request $request, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('job_application.view') || $user->hasPermission('job_application.create'), 403);
        $query = JobApplication::query()->with(['jobRequest:id,title,country,employer_profile_id', 'worker:id,name']);
        if ($user->isCandidate()) {
            $query->where('worker_user_id', $user->id);
        } elseif ($user->isEmployer()) {
            $employerId = $user->employerProfile()->value('id');
            abort_unless($employerId, 404);
            $query->whereHas('jobRequest', fn ($jobs) => $jobs->where('employer_profile_id', $employerId));
        } elseif (! $user->hasPermission('job_application.view')) {
            abort(403);
        }
        $audit->access($request, $user, 'View authorized job applications');

        return response()->json($query->latest()->paginate(20));
    }

    public function updateApplication(Request $request, JobApplication $jobApplication, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('job_application.update'), 403);
        if ($request->user()->isEmployer()) {
            abort_unless($jobApplication->jobRequest->employer_profile_id === $request->user()->employerProfile()->value('id'), 404);
        }
        $validated = $request->validate([
            'status' => ['required', 'in:under_verification,vetted,approved_for_recruitment,shortlisted,interview_scheduled,selected,application_rejected,application_withdrawn,offer_issued,offer_accepted,contract_signed'],
            'candidate_note' => ['nullable', 'string', 'max:5000'],
        ]);
        $previous = $jobApplication->status;
        $jobApplication->fill($validated + ['updated_by' => $request->user()->id])->save();
        $audit->record($request, 'job_application.status_changed', $jobApplication, ['previous_status' => $previous, 'new_status' => $jobApplication->status]);

        return response()->json(['application' => $jobApplication->fresh()]);
    }

    public function scheduleInterview(Request $request, JobApplication $jobApplication, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('interview.manage'), 403);
        $this->ensureApplicationInScope($request, $jobApplication);
        $validated = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
            'timezone' => ['required', 'timezone'],
            'format' => ['required', 'in:video,in_person,phone'],
            'location' => ['nullable', 'string', 'max:500'],
        ]);
        $interview = $jobApplication->interviews()->create($validated + [
            'scheduled_by' => $request->user()->id,
            'status' => 'scheduled',
        ]);
        $jobApplication->forceFill(['status' => 'interview_scheduled', 'updated_by' => $request->user()->id])->save();
        $audit->record($request, 'interview.scheduled', $interview);

        return response()->json(['interview' => $interview], 201);
    }

    public function issueOffer(Request $request, JobApplication $jobApplication, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('offer.manage'), 403);
        $this->ensureApplicationInScope($request, $jobApplication);
        $validated = $request->validate([
            'salary' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'contract_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'terms' => ['nullable', 'array'],
            'expires_at' => ['required', 'date', 'after:now'],
        ]);
        $offer = $jobApplication->offers()->create($validated + [
            'issued_by' => $request->user()->id,
            'currency' => strtoupper($validated['currency']),
            'status' => 'issued',
        ]);
        $jobApplication->forceFill(['status' => 'offer_issued', 'updated_by' => $request->user()->id])->save();
        $audit->record($request, 'employment_offer.issued', $offer);

        return response()->json(['offer' => $offer], 201);
    }

    public function respondToOffer(Request $request, EmploymentOffer $employmentOffer, AuditLogger $audit): JsonResponse
    {
        abort_unless($employmentOffer->application->worker_user_id === $request->user()->id, 404);
        abort_if($employmentOffer->status !== 'issued' || ($employmentOffer->expires_at && $employmentOffer->expires_at->isPast()), 409, 'This offer is no longer available.');
        $validated = $request->validate(['decision' => ['required', 'in:accepted,declined']]);
        DB::transaction(function () use ($employmentOffer, $validated, $request, $audit): void {
            $employmentOffer->forceFill(['status' => $validated['decision'], 'responded_at' => now()])->save();
            $employmentOffer->application->forceFill([
                'status' => $validated['decision'] === 'accepted' ? 'offer_accepted' : 'offer_declined',
                'updated_by' => $request->user()->id,
            ])->save();
            $audit->record($request, 'employment_offer.responded', $employmentOffer, ['decision' => $validated['decision']]);
        });

        return response()->json(['offer' => $employmentOffer->fresh()]);
    }

    private function ensureApplicationInScope(Request $request, JobApplication $application): void
    {
        if ($request->user()->isEmployer()) {
            abort_unless($application->jobRequest->employer_profile_id === $request->user()->employerProfile()->value('id'), 404);
        }
    }
}
