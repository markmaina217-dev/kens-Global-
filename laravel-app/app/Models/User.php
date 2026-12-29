<?php

namespace App\Models;

use App\Notifications\QueuedPasswordResetNotification;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements CanResetPasswordContract
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'google_id',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'phone_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'mfa_enabled' => 'boolean',
            'mfa_secret' => 'encrypted',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true)
            || $this->hasRole('super_admin');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new QueuedPasswordResetNotification($token));
    }

    public function isClient(): bool
    {
        return $this->isCandidate();
    }

    public function isCandidate(): bool
    {
        return in_array($this->role, ['candidate', 'client', 'deployed_worker'], true)
            || $this->hasRole('candidate')
            || $this->hasRole('deployed_worker');
    }

    public function isEmployer(): bool
    {
        return in_array($this->role, ['employer', 'employer_admin', 'employer_recruitment_officer'], true)
            || $this->hasRole('employer_admin')
            || $this->hasRole('employer_recruitment_officer');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withPivot(['assigned_by', 'assigned_at']);
    }

    public function workerProfile(): HasOne
    {
        return $this->hasOne(WorkerProfile::class);
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function employerProfile(): HasOne
    {
        return $this->hasOne(EmployerProfile::class, 'owner_user_id');
    }

    public function hasRole(string $role): bool
    {
        if ($this->role === $role || ($role === 'super_admin' && $this->role === 'admin')) {
            return true;
        }

        return $this->roles()->where('name', $role)->exists();
    }

    public function assignRole(string $role, ?int $assignedBy = null): void
    {
        $roleRecord = Role::query()->where('name', $role)->firstOrFail();
        $this->roles()->syncWithoutDetaching([$roleRecord->id => [
            'assigned_by' => $assignedBy,
            'assigned_at' => now(),
        ]]);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->roles()->whereHas('permissions', function ($query) use ($permission): void {
            $query->where('name', $permission);
        })->exists();
    }
}
