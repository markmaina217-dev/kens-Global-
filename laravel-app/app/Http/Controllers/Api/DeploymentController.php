<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeploymentRecord;
use App\Models\DeploymentStatusHistory;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeploymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('deployment.view'), 403);
        $query = DeploymentRecord::query()->with(['employer:id,company_name', 'worker:id,name']);

        if ($user->isCandidate()) {
            $query->where('worker_user_id', $user->id);
        } elseif ($user->isEmployer()) {
            $employerId = $user->employerProfile()->value('id');
            abort_unless($employerId, 404);
            $query->where('employer_profile_id', $employerId);
        }

        return response()->json($query->latest()->paginate(20));
    }

    public function update(Request $request, DeploymentRecord $deploymentRecord, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('deployment.manage'), 403);
        $validated = $request->validate([
            'status' => ['required', 'in:selected,medical_examination,police_clearance,visa_processing,visa_approved,travel_preparation,ticketed,deployed,arrival_confirmed,active_employment,on_hold,cancelled,contract_completed,returned_home'],
            'medical_date' => ['sometimes', 'nullable', 'date'],
            'police_clearance_date' => ['sometimes', 'nullable', 'date'],
            'visa_submitted_at' => ['sometimes', 'nullable', 'date'],
            'visa_approved_at' => ['sometimes', 'nullable', 'date'],
            'flight_date' => ['sometimes', 'nullable', 'date'],
            'arrival_date' => ['sometimes', 'nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $previous = $deploymentRecord->status;
        DB::transaction(function () use ($request, $deploymentRecord, $validated, $previous, $audit): void {
            $deploymentRecord->fill(collect($validated)->except('notes')->all());
            $deploymentRecord->managed_by = $request->user()->id;
            $deploymentRecord->save();
            DeploymentStatusHistory::create([
                'deployment_record_id' => $deploymentRecord->id,
                'previous_status' => $previous,
                'new_status' => $deploymentRecord->status,
                'changed_by' => $request->user()->id,
                'notes' => $validated['notes'] ?? null,
            ]);
            $audit->record($request, 'deployment.status_changed', $deploymentRecord, [
                'previous_status' => $previous,
                'new_status' => $deploymentRecord->status,
            ]);
        });

        return response()->json(['deployment' => $deploymentRecord->fresh()->load('statusHistory')]);
    }
}
