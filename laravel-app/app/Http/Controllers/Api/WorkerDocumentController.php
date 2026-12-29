<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DocumentVerification;
use App\Models\User;
use App\Models\WorkerDocument;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class WorkerDocumentController extends Controller
{
    public function index(Request $request, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('document.view'), 403);
        $staffView = $user->hasPermission('candidate.profile.view')
            && ! $user->hasRole('candidate') && ! $user->hasRole('deployed_worker');
        $documents = WorkerDocument::query()->with('worker:id,name,email')
            ->when(! $user->isAdmin() && ! $staffView, fn ($query) => $query->where(function ($scope) use ($user): void {
                $scope->where('worker_user_id', $user->id);
            }))
            ->latest()->paginate(20);
        foreach ($documents as $document) $audit->access($request, $document, 'List private worker documents');

        return response()->json($documents);
    }

    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('document.upload'), 403);
        $validated = $request->validate([
            'type' => ['required', 'in:national_id,passport,cv,academic_certificate,trade_certificate,medical_report,police_clearance,employment_contract,visa,flight_ticket,insurance,other'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:20480'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'worker_user_id' => ['sometimes', 'integer', 'exists:users,id'],
        ]);

        $workerId = $request->user()->id;
        if (isset($validated['worker_user_id'])) {
            abort_unless($request->user()->hasPermission('candidate.profile.update')
                && ! $request->user()->hasRole('candidate') && ! $request->user()->hasRole('deployed_worker'), 403);
            $workerId = (int) $validated['worker_user_id'];
            unset($validated['worker_user_id']);
        }

        $file = $validated['file'];
        $path = $file->store('worker-documents/'.$workerId, 'local');
        $document = WorkerDocument::create([
            'worker_user_id' => $workerId,
            'uploaded_by' => $request->user()->id,
            'type' => $validated['type'],
            'original_name' => $file->getClientOriginalName(),
            'private_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'expires_at' => $validated['expires_at'] ?? null,
            'verification_status' => 'pending',
        ]);
        $audit->record($request, 'worker_document.uploaded', $document, ['type' => $document->type]);

        return response()->json(['document' => $document], 201);
    }

    public function verify(Request $request, WorkerDocument $workerDocument, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('document.verify'), 403);
        $validated = $request->validate([
            'result' => ['required', 'in:approved,rejected,needs_changes'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $workerDocument->forceFill(['verification_status' => $validated['result']])->save();
        $verification = DocumentVerification::create([
            'worker_document_id' => $workerDocument->id,
            'verified_by' => $request->user()->id,
            'result' => $validated['result'],
            'notes' => $validated['notes'] ?? null,
            'verified_at' => now(),
        ]);
        $audit->record($request, 'worker_document.verified', $workerDocument, ['result' => $validated['result']]);

        return response()->json(['document' => $workerDocument->fresh(), 'verification' => $verification]);
    }

    public function downloadLink(Request $request, WorkerDocument $workerDocument, AuditLogger $audit): JsonResponse
    {
        $this->authorizeDocument($request->user(), $workerDocument);
        $audit->access($request, $workerDocument, 'Create short-lived private document link');

        return response()->json([
            'url' => URL::temporarySignedRoute('api.documents.download', now()->addMinutes(5), ['workerDocument' => $workerDocument->id]),
            'expires_at' => now()->addMinutes(5)->toIso8601String(),
        ]);
    }

    public function download(Request $request, WorkerDocument $workerDocument, AuditLogger $audit)
    {
        $this->authorizeDocument($request->user(), $workerDocument);
        abort_unless(Storage::disk('local')->exists($workerDocument->private_path), 404);
        $audit->access($request, $workerDocument, 'Download private worker document');

        return Storage::disk('local')->download($workerDocument->private_path, $workerDocument->original_name);
    }

    private function authorizeDocument(User $user, WorkerDocument $document): void
    {
        abort_unless($user->hasPermission('document.view'), 403);
        if ($document->worker_user_id === $user->id || $user->isAdmin()) return;

        abort_unless($user->hasPermission('candidate.profile.view')
            && ! $user->hasRole('candidate') && ! $user->hasRole('deployed_worker'), 403);
    }
}
