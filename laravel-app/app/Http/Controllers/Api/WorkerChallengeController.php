<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChallengeAssignment;
use App\Models\ChallengeEvidence;
use App\Models\ChallengeEscalation;
use App\Models\ChallengeFollowup;
use App\Models\ChallengeMessage;
use App\Models\User;
use App\Models\WorkerChallenge;
use App\Notifications\CriticalWorkerChallengeAlert;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WorkerChallengeController extends Controller
{
    public function index(Request $request, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('worker_challenge.view_all')
            || $user->hasPermission('worker_challenge.view_assigned')
            || $user->hasPermission('worker_challenge.view_unassigned')
            || $user->hasPermission('worker_challenge.view_own'), 403);

        $cases = WorkerChallenge::query()->visibleTo($user)->with('assignedOfficer:id,name')
            ->latest()->paginate(20);
        foreach ($cases as $case) $audit->access($request, $case, 'List restricted worker welfare cases');

        return response()->json($cases);
    }

    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('worker_challenge.create'), 403);
        $validated = $request->validate([
            'category' => ['required', 'in:salary_delay,contract_violation,harassment,unsafe_work,accommodation,food_welfare,restricted_movement,medical_emergency,employer_misconduct,discrimination,general,other'],
            'urgency' => ['required', 'in:low,medium,high,critical'],
            'description' => ['required', 'string', 'min:10', 'max:20000'],
            'incident_date' => ['nullable', 'date', 'before_or_equal:today'],
            'country' => ['nullable', 'string', 'size:2'],
            'preferred_contact' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_if:location_consent,1'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_if:location_consent,1'],
            'location_consent' => ['sometimes', 'boolean'],
            'deployment_record_id' => ['nullable', 'integer', 'exists:deployment_records,id'],
        ]);
        $validated['country'] = isset($validated['country']) ? strtoupper($validated['country']) : null;
        $validated['location_consent'] = (bool) ($validated['location_consent'] ?? false);
        if (! $validated['location_consent']) {
            $validated['latitude'] = null;
            $validated['longitude'] = null;
        }

        $challenge = DB::transaction(function () use ($request, $validated, $audit): WorkerChallenge {
            $challenge = WorkerChallenge::create($validated + [
                'worker_user_id' => $request->user()->id,
                'status' => 'new',
            ]);
            $audit->record($request, 'worker_challenge.created', $challenge, ['urgency' => $challenge->urgency]);

            return $challenge;
        });

        if ($challenge->urgency === 'critical') {
            User::query()->whereHas('roles', fn ($roles) => $roles->whereIn('name', ['welfare_officer', 'super_admin']))
                ->each(fn (User $officer) => $officer->notify(new CriticalWorkerChallengeAlert($challenge->id)));
        }

        return response()->json([
            'challenge' => $challenge,
            'emergency_notice' => 'For immediate danger, contact local emergency services. This report is not a substitute for emergency services.',
        ], 201);
    }

    public function show(Request $request, WorkerChallenge $workerChallenge, AuditLogger $audit): JsonResponse
    {
        $challenge = WorkerChallenge::query()->visibleTo($request->user())->findOrFail($workerChallenge->id);
        $audit->access($request, $challenge, 'Review worker welfare case');
        $isWorker = $challenge->worker_user_id === $request->user()->id;
        $challenge->load(['assignedOfficer:id,name', 'evidence', 'messages' => function ($messages) use ($isWorker): void {
            if ($isWorker) $messages->where('worker_visible', true);
            $messages->latest();
        }, 'followups' => function ($followups) use ($isWorker): void {
            if ($isWorker) $followups->where('worker_visible', true);
            $followups->latest();
        }]);

        return response()->json(['challenge' => $challenge]);
    }

    public function assign(Request $request, WorkerChallenge $workerChallenge, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('worker_challenge.assign'), 403);
        $validated = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $officer = User::query()->whereKey($validated['user_id'])
            ->whereHas('roles', fn ($roles) => $roles->where('name', 'welfare_officer'))->firstOrFail();

        DB::transaction(function () use ($request, $workerChallenge, $officer, $audit): void {
            ChallengeAssignment::query()->where('worker_challenge_id', $workerChallenge->id)
                ->whereNull('unassigned_at')->update(['unassigned_at' => now()]);
            ChallengeAssignment::create([
                'worker_challenge_id' => $workerChallenge->id,
                'assigned_to' => $officer->id,
                'assigned_by' => $request->user()->id,
            ]);
            $workerChallenge->forceFill(['assigned_to' => $officer->id])->save();
            $audit->record($request, 'worker_challenge.assigned', $workerChallenge, ['assigned_to' => $officer->id]);
        });

        return response()->json(['challenge' => $workerChallenge->fresh()->load('assignedOfficer:id,name')]);
    }

    public function update(Request $request, WorkerChallenge $workerChallenge, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('worker_challenge.update'), 403);
        $challenge = WorkerChallenge::query()->visibleTo($request->user())->findOrFail($workerChallenge->id);
        $validated = $request->validate([
            'status' => ['sometimes', 'in:new,under_investigation,worker_contacted,escalated,awaiting_external_response,resolved,closed,reopened,unable_to_contact,referred_to_emergency_services'],
            'urgency' => ['sometimes', 'in:low,medium,high,critical'],
        ]);
        $challenge->fill($validated);
        if (in_array($validated['status'] ?? null, ['resolved', 'closed'], true)) $challenge->closed_at = now();
        if (($validated['status'] ?? null) === 'reopened') $challenge->closed_at = null;
        $challenge->save();
        $audit->record($request, 'worker_challenge.updated', $challenge, $validated);

        return response()->json(['challenge' => $challenge]);
    }

    public function message(Request $request, WorkerChallenge $workerChallenge, AuditLogger $audit): JsonResponse
    {
        $challenge = WorkerChallenge::query()->visibleTo($request->user())->findOrFail($workerChallenge->id);
        $isWorker = $challenge->worker_user_id === $request->user()->id;
        abort_unless($isWorker || $request->user()->hasPermission('worker_challenge.respond'), 403);
        $validated = $request->validate(['body' => ['required', 'string', 'min:1', 'max:10000']]);
        $message = $challenge->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $validated['body'],
            'worker_visible' => true,
        ]);
        $audit->record($request, 'worker_challenge.message_created', $challenge);

        return response()->json(['message' => $message], 201);
    }

    public function followup(Request $request, WorkerChallenge $workerChallenge, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('worker_challenge.update'), 403);
        $challenge = WorkerChallenge::query()->visibleTo($request->user())->findOrFail($workerChallenge->id);
        $validated = $request->validate([
            'kind' => ['required', 'in:internal_note,worker_update,follow_up'],
            'content' => ['required', 'string', 'max:10000'],
            'follow_up_at' => ['nullable', 'date', 'after:now'],
        ]);
        $workerVisible = $validated['kind'] === 'worker_update' && $request->user()->hasPermission('worker_challenge.respond');
        $followup = $challenge->followups()->create([
            'created_by' => $request->user()->id,
            'kind' => $validated['kind'],
            'content' => $validated['content'],
            'follow_up_at' => $validated['follow_up_at'] ?? null,
            'worker_visible' => $workerVisible,
        ]);
        $audit->record($request, 'worker_challenge.followup_created', $challenge, ['kind' => $followup->kind]);

        return response()->json(['followup' => $followup], 201);
    }

    public function escalate(Request $request, WorkerChallenge $workerChallenge, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('worker_challenge.escalate'), 403);
        $challenge = WorkerChallenge::query()->visibleTo($request->user())->findOrFail($workerChallenge->id);
        $validated = $request->validate([
            'target_organization' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'min:10', 'max:10000'],
        ]);
        $escalation = ChallengeEscalation::create([
            'worker_challenge_id' => $challenge->id,
            'created_by' => $request->user()->id,
            'target_organization' => $validated['target_organization'],
            'summary' => $validated['summary'],
            'status' => 'pending',
        ]);
        $challenge->forceFill(['status' => 'escalated'])->save();
        $audit->record($request, 'worker_challenge.escalated', $challenge, ['target_organization' => $escalation->target_organization]);

        return response()->json(['escalation' => $escalation], 201);
    }

    public function uploadEvidence(Request $request, WorkerChallenge $workerChallenge, AuditLogger $audit): JsonResponse
    {
        $challenge = WorkerChallenge::query()->visibleTo($request->user())->findOrFail($workerChallenge->id);
        abort_unless($challenge->worker_user_id === $request->user()->id
            || $request->user()->hasPermission('worker_challenge.update'), 403);
        $validated = $request->validate(['file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,doc,docx,m4a,mp3,wav,mp4', 'max:20480']]);
        $file = $validated['file'];
        $path = $file->store('welfare/'.$challenge->id, 'local');
        $evidence = $challenge->evidence()->create([
            'uploaded_by' => $request->user()->id,
            'private_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
        ]);
        $audit->record($request, 'worker_challenge.evidence_uploaded', $challenge);

        return response()->json(['evidence' => $evidence], 201);
    }

    public function downloadEvidence(Request $request, WorkerChallenge $workerChallenge, ChallengeEvidence $evidence, AuditLogger $audit)
    {
        $challenge = WorkerChallenge::query()->visibleTo($request->user())->findOrFail($workerChallenge->id);
        abort_unless($evidence->worker_challenge_id === $challenge->id, 404);
        abort_unless(Storage::disk('local')->exists($evidence->private_path), 404);
        $audit->access($request, $challenge, 'Download restricted welfare evidence');

        return Storage::disk('local')->download($evidence->private_path, $evidence->original_name);
    }
}
