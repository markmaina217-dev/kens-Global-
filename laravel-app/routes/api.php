<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AdminPlatformController;
use App\Http\Controllers\Api\CandidateProfileController;
use App\Http\Controllers\Api\DeploymentController;
use App\Http\Controllers\Api\EmployerDocumentController;
use App\Http\Controllers\Api\EmployerInquiryController;
use App\Http\Controllers\Api\EmployerProfileController;
use App\Http\Controllers\Api\FinanceController;
use App\Http\Controllers\Api\JobRequestController;
use App\Http\Controllers\Api\RecruitmentController;
use App\Http\Controllers\Api\ReferenceDataController;
use App\Http\Controllers\Api\SiteMediaController;
use App\Http\Controllers\Api\WorkerChallengeController;
use App\Http\Controllers\Api\WorkerDocumentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/jobs', [JobRequestController::class, 'publicIndex'])->name('api.jobs.index');
Route::get('/reference-data', [ReferenceDataController::class, 'index'])->name('api.reference-data');
Route::get('/site-media', [SiteMediaController::class, 'index'])->name('api.site-media');
Route::post('/employer-inquiries', [EmployerInquiryController::class, 'store'])->middleware('throttle:5,1');
Route::post('/register', [AuthController::class, 'register'])->middleware('web');
Route::post('/login', [AuthController::class, 'login'])->middleware('web');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('password-reset.throttle');
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

Route::middleware(['web', 'auth:sanctum', 'account.active'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/user/role', [AuthController::class, 'selectRole']);

    Route::get('/me/profile', [CandidateProfileController::class, 'show'])->middleware('permission:candidate.profile.view');
    Route::patch('/me/profile', [CandidateProfileController::class, 'update'])->middleware('permission:candidate.profile.update');
    Route::get('/me/applications', [JobRequestController::class, 'myApplications'])->middleware('permission:job_application.create');

    Route::get('/employer/profile', [EmployerProfileController::class, 'show'])->middleware('permission:employer.profile.view');
    Route::post('/employer/profile', [EmployerProfileController::class, 'store'])->middleware('permission:employer.profile.create');
    Route::patch('/employer/profile', [EmployerProfileController::class, 'update'])->middleware('permission:employer.profile.update');
    Route::get('/employer/job-requests', [JobRequestController::class, 'employerIndex'])->middleware('permission:job_request.view');
    Route::post('/employer/job-requests', [JobRequestController::class, 'store'])->middleware('permission:job_request.create');
    Route::get('/employer/documents', [EmployerDocumentController::class, 'index'])->middleware('permission:employer.profile.view');
    Route::post('/employer/documents', [EmployerDocumentController::class, 'store'])->middleware('permission:employer.profile.update');
    Route::post('/employer/documents/{employerDocument}/verify', [EmployerDocumentController::class, 'verify'])->middleware('permission:employer.profile.verify');
    Route::get('/employer/documents/{employerDocument}/download-link', [EmployerDocumentController::class, 'downloadLink'])->middleware('permission:employer.profile.view');
    Route::get('/employer/documents/{employerDocument}/download', [EmployerDocumentController::class, 'download'])
        ->middleware(['permission:employer.profile.view', 'signed'])->name('api.employer-documents.download');

    Route::post('/job-requests/{jobRequest}/approve', [JobRequestController::class, 'approve'])->middleware('permission:job_request.approve');
    Route::post('/jobs/{jobRequest}/apply', [JobRequestController::class, 'apply'])->middleware('permission:job_application.create');
    Route::get('/applications', [RecruitmentController::class, 'applications']);
    Route::patch('/applications/{jobApplication}', [RecruitmentController::class, 'updateApplication'])->middleware('permission:job_application.update');
    Route::post('/applications/{jobApplication}/interviews', [RecruitmentController::class, 'scheduleInterview'])->middleware('permission:interview.manage');
    Route::post('/applications/{jobApplication}/offers', [RecruitmentController::class, 'issueOffer'])->middleware('permission:offer.manage');
    Route::post('/offers/{employmentOffer}/respond', [RecruitmentController::class, 'respondToOffer'])->middleware('permission:job_application.create');

    Route::get('/documents', [WorkerDocumentController::class, 'index'])->middleware('permission:document.view');
    Route::post('/documents', [WorkerDocumentController::class, 'store'])->middleware('permission:document.upload');
    Route::post('/documents/{workerDocument}/verify', [WorkerDocumentController::class, 'verify'])->middleware('permission:document.verify');
    Route::get('/documents/{workerDocument}/download-link', [WorkerDocumentController::class, 'downloadLink'])->middleware('permission:document.view');
    Route::get('/documents/{workerDocument}/download', [WorkerDocumentController::class, 'download'])
        ->middleware(['permission:document.view', 'signed'])->name('api.documents.download');

    Route::get('/welfare-cases', [WorkerChallengeController::class, 'index']);
    Route::post('/welfare-cases', [WorkerChallengeController::class, 'store'])->middleware('permission:worker_challenge.create');
    Route::get('/welfare-cases/{workerChallenge}', [WorkerChallengeController::class, 'show']);
    Route::patch('/welfare-cases/{workerChallenge}', [WorkerChallengeController::class, 'update'])->middleware('permission:worker_challenge.update');
    Route::post('/welfare-cases/{workerChallenge}/assign', [WorkerChallengeController::class, 'assign'])->middleware('permission:worker_challenge.assign');
    Route::post('/welfare-cases/{workerChallenge}/messages', [WorkerChallengeController::class, 'message']);
    Route::post('/welfare-cases/{workerChallenge}/followups', [WorkerChallengeController::class, 'followup'])->middleware('permission:worker_challenge.update');
    Route::post('/welfare-cases/{workerChallenge}/escalations', [WorkerChallengeController::class, 'escalate'])->middleware('permission:worker_challenge.escalate');
    Route::post('/welfare-cases/{workerChallenge}/evidence', [WorkerChallengeController::class, 'uploadEvidence']);
    Route::get('/welfare-cases/{workerChallenge}/evidence/{evidence}', [WorkerChallengeController::class, 'downloadEvidence']);

    Route::get('/deployments', [DeploymentController::class, 'index'])->middleware('permission:deployment.view');
    Route::patch('/deployments/{deploymentRecord}', [DeploymentController::class, 'update'])->middleware('permission:deployment.manage');

    Route::get('/invoices', [FinanceController::class, 'invoices'])->middleware('permission:finance.view');
    Route::post('/invoices', [FinanceController::class, 'createInvoice'])->middleware('permission:finance.manage');
    Route::post('/invoices/{invoice}/payments', [FinanceController::class, 'recordPayment'])->middleware('permission:finance.manage');

    Route::prefix('admin')->middleware('permission:reports.view')->group(function (): void {
        Route::get('/overview', [AdminPlatformController::class, 'overview']);
        Route::get('/employer-inquiries', [EmployerInquiryController::class, 'index']);
    });
    Route::prefix('admin')->middleware('permission:role.manage')->group(function (): void {
        Route::get('/roles', [AdminPlatformController::class, 'roles']);
        Route::put('/users/{user}/roles', [AdminPlatformController::class, 'assignRoles']);
    });
    Route::prefix('admin')->middleware('permission:staff.manage')->group(function (): void {
        Route::post('/staff', [AdminPlatformController::class, 'createStaff']);
        Route::post('/users/{user}/suspend', [AdminPlatformController::class, 'suspend']);
        Route::post('/users/{user}/reactivate', [AdminPlatformController::class, 'reactivate']);
    });
    Route::prefix('admin')->middleware('permission:employer.profile.verify')->group(function (): void {
        Route::post('/employers/{employerProfile}/verify', [AdminPlatformController::class, 'verifyEmployer']);
    });
    Route::prefix('admin')->middleware('permission:audit.view')->group(function (): void {
        Route::get('/audit-logs', [AdminPlatformController::class, 'auditLogs']);
        Route::get('/activity', [AdminPlatformController::class, 'activity']);
    });
    Route::prefix('admin')->middleware('permission:system.settings.manage')->group(function (): void {
        Route::put('/settings/{key}', [AdminPlatformController::class, 'updateSetting']);
        Route::post('/site-media/{slot}', [SiteMediaController::class, 'store']);
    });
});
