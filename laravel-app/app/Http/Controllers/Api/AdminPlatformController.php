<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DataAccessLog;
use App\Models\EmployerProfile;
use App\Models\EmployerInquiry;
use App\Models\JobApplication;
use App\Models\JobRequest;
use App\Models\LoginHistory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WorkerChallenge;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class AdminPlatformController extends Controller
{
    public function overview(): JsonResponse
    {
        return response()->json([
            'candidates' => User::query()->whereIn('role', ['candidate', 'client'])->count(),
            'pending_employers' => EmployerProfile::query()->where('verification_status', 'pending')->count(),
            'active_employers' => EmployerProfile::query()->where('verification_status', 'verified')->count(),
            'pending_job_requests' => JobRequest::query()->where('status', 'pending')->count(),
            'active_applications' => JobApplication::query()->whereNotIn('status', ['application_rejected', 'application_withdrawn'])->count(),
            'deployed_workers' => User::query()->where('role', 'deployed_worker')->count(),
            'active_welfare_cases' => WorkerChallenge::query()->whereNotIn('status', ['resolved', 'closed'])->count(),
            'critical_welfare_cases' => WorkerChallenge::query()->where('urgency', 'critical')->whereNotIn('status', ['resolved', 'closed'])->count(),
        ]);
    }

    public function roles(): JsonResponse
    {
        return response()->json(Role::query()->with('permissions:id,name,label,module')->orderBy('name')->get());
    }

    public function assignRoles(Request $request, User $user, AuditLogger $audit): JsonResponse
    {
        abort_if($user->id === $request->user()->id && ! $request->user()->hasRole('super_admin'), 403);
        $validated = $request->validate(['roles' => ['required', 'array', 'min:1'], 'roles.*' => ['string', 'exists:roles,name']]);
        $roles = Role::query()->whereIn('name', $validated['roles'])->get();
        if ($roles->contains('name', 'super_admin')) abort_unless($request->user()->hasRole('super_admin'), 403);

        DB::transaction(function () use ($user, $roles, $request, $audit): void {
            $user->roles()->sync($roles->mapWithKeys(fn (Role $role): array => [$role->id => [
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
            ]])->all());
            $audit->record($request, 'user.roles_assigned', $user, ['roles' => $roles->pluck('name')->all()]);
        });

        return response()->json(['user' => $user->fresh()->load('roles:id,name,label')]);
    }

    public function createStaff(Request $request, AuditLogger $audit): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'exists:roles,name'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
        ]);
        $role = Role::query()->where('name', $validated['role'])->first();
        abort_unless($role && ! $role->is_external && $role->name !== 'super_admin', 422, 'Choose a valid internal staff role.');

        $user = DB::transaction(function () use ($validated, $request, $audit): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => mb_strtolower($validated['email']),
                'password' => str()->random(64),
                'role' => 'staff',
                'status' => 'active',
            ]);
            $user->assignRole($validated['role'], $request->user()->id);
            $user->staffProfile()->create([
                'job_title' => $validated['job_title'] ?? null,
                'department' => $validated['department'] ?? null,
            ]);
            $audit->record($request, 'staff.created', $user, ['role' => $validated['role']]);

            return $user;
        });
        Password::sendResetLink(['email' => $user->email]);

        return response()->json(['user' => $user->load('roles:id,name,label', 'staffProfile')], 201);
    }

    public function setAccountStatus(Request $request, User $user, string $status, AuditLogger $audit): JsonResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot suspend your own account.');
        abort_unless(in_array($status, ['active', 'suspended'], true), 404);
        $user->forceFill([
            'status' => $status,
            'suspended_at' => $status === 'suspended' ? now() : null,
        ])->save();

        if ($status === 'suspended') {
            $user->tokens()->delete();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }
        }
        $audit->record($request, 'user.account_'.$status, $user);

        return response()->json(['user' => $user->fresh()->only(['id', 'name', 'email', 'role', 'status', 'suspended_at'])]);
    }

    public function suspend(Request $request, User $user, AuditLogger $audit): JsonResponse
    {
        return $this->setAccountStatus($request, $user, 'suspended', $audit);
    }

    public function reactivate(Request $request, User $user, AuditLogger $audit): JsonResponse
    {
        return $this->setAccountStatus($request, $user, 'active', $audit);
    }

    public function verifyEmployer(Request $request, EmployerProfile $employerProfile, AuditLogger $audit): JsonResponse
    {
        $validated = $request->validate(['result' => ['required', 'in:verified,rejected,needs_changes'], 'notes' => ['nullable', 'string', 'max:5000']]);
        if ($validated['result'] === 'verified') {
            abort_unless($employerProfile->documents()->where('type', 'company_registration')->where('verification_status', 'verified')->exists(), 422, 'A verified company registration document is required before verification.');
        }
        $employerProfile->forceFill([
            'verification_status' => $validated['result'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ])->save();
        $audit->record($request, 'employer.profile_verified', $employerProfile, ['result' => $validated['result'], 'notes' => $validated['notes'] ?? null]);

        return response()->json(['employer' => $employerProfile->fresh()]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        return response()->json(AuditLog::query()->with('actor:id,name,email')->latest()->paginate(50));
    }

    public function activity(Request $request): JsonResponse
    {
        $validated = $request->validate(['role' => ['nullable', 'in:all,candidate,employer']]);
        $role = $validated['role'] ?? 'all';
        $accountQuery = User::query()->select('id')->where(function ($users) use ($role): void {
            $roles = match ($role) {
                'candidate' => ['candidate', 'client', 'deployed_worker'],
                'employer' => ['employer', 'employer_admin', 'employer_recruitment_officer'],
                default => ['candidate', 'client', 'deployed_worker', 'employer', 'employer_admin', 'employer_recruitment_officer'],
            };
            $users->whereIn('role', $roles)->orWhereHas('roles', fn ($query) => $query->whereIn('name', $roles));
        });

        $events = AuditLog::query()->with('actor:id,name,email,role')
            ->whereIn('actor_id', (clone $accountQuery)->select('id'))
            ->latest()->paginate(50, ['*'], 'events_page');
        $emailQuery = User::query()->select('email')->whereIn('id', (clone $accountQuery)->select('id'));
        $logins = LoginHistory::query()->with('user:id,name,email,role')
            ->where(function ($query) use ($accountQuery, $emailQuery): void {
                $query->whereIn('user_id', (clone $accountQuery)->select('id'))
                    ->orWhereIn('email_address', $emailQuery);
            })->latest('attempted_at')->paginate(50, ['*'], 'logins_page');
        $views = DataAccessLog::query()->with('actor:id,name,email,role')
            ->whereIn('actor_id', (clone $accountQuery)->select('id'))
            ->latest('accessed_at')->paginate(50, ['*'], 'views_page');
        $inquiries = $role === 'candidate'
            ? null
            : EmployerInquiry::query()->latest()->paginate(50, ['*'], 'inquiries_page');

        return response()->json(['role' => $role, 'events' => $events, 'logins' => $logins, 'views' => $views, 'inquiries' => $inquiries]);
    }

    public function updateSetting(Request $request, string $key, AuditLogger $audit): JsonResponse
    {
        $validated = $request->validate(['value' => ['present']]);
        $setting = SystemSetting::updateOrCreate(['key' => $key], [
            'value' => $validated['value'],
            'updated_by' => $request->user()->id,
        ]);
        $audit->record($request, 'system_setting.updated', $setting, ['key' => $key]);

        return response()->json(['setting' => $setting]);
    }
}
