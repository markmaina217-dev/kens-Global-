<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployerDocument;
use App\Models\EmployerProfile;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class EmployerDocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $employer = $this->employerFor($request);
        abort_unless($employer, 404);

        return response()->json($employer->documents()->latest()->paginate(20));
    }

    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('employer.profile.update'), 403);
        $employer = $this->employerFor($request);
        abort_unless($employer && $employer->owner_user_id === $request->user()->id, 403);
        $validated = $request->validate([
            'type' => ['required', 'in:company_registration,license,authorized_representative,other'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:20480'],
        ]);
        $file = $validated['file'];
        $document = $employer->documents()->create([
            'uploaded_by' => $request->user()->id,
            'type' => $validated['type'],
            'original_name' => $file->getClientOriginalName(),
            'private_path' => $file->store('employer-documents/'.$employer->id, 'local'),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
        ]);
        $audit->record($request, 'employer_document.uploaded', $document, ['type' => $document->type]);

        return response()->json(['document' => $document], 201);
    }

    public function verify(Request $request, EmployerDocument $employerDocument, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('employer.profile.verify'), 403);
        $validated = $request->validate(['result' => ['required', 'in:verified,rejected,needs_changes']]);
        $employerDocument->forceFill([
            'verification_status' => $validated['result'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ])->save();
        $audit->record($request, 'employer_document.verified', $employerDocument, ['result' => $validated['result']]);

        return response()->json(['document' => $employerDocument->fresh()]);
    }

    public function downloadLink(Request $request, EmployerDocument $employerDocument, AuditLogger $audit): JsonResponse
    {
        $this->authorizeDocument($request, $employerDocument);
        $expiresAt = now()->addMinutes(5);
        $audit->access($request, $employerDocument, 'Create short-lived employer document link');

        return response()->json([
            'url' => URL::temporarySignedRoute('api.employer-documents.download', $expiresAt, ['employerDocument' => $employerDocument->id]),
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }

    public function download(Request $request, EmployerDocument $employerDocument, AuditLogger $audit)
    {
        $this->authorizeDocument($request, $employerDocument);
        abort_unless(Storage::disk('local')->exists($employerDocument->private_path), 404);
        $audit->access($request, $employerDocument, 'Download private employer document');

        return Storage::disk('local')->download($employerDocument->private_path, $employerDocument->original_name);
    }

    private function authorizeDocument(Request $request, EmployerDocument $document): void
    {
        $user = $request->user();
        if ($user->isAdmin() || $user->hasPermission('employer.profile.verify')) return;
        abort_unless($this->employerFor($request)?->id === $document->employer_profile_id, 404);
    }

    private function employerFor(Request $request): ?EmployerProfile
    {
        return EmployerProfile::query()->where(function ($query) use ($request): void {
            $query->where('owner_user_id', $request->user()->id)
                ->orWhereHas('staff', fn ($staff) => $staff->where('users.id', $request->user()->id));
        })->first();
    }
}
