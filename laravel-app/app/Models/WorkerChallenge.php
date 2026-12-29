<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkerChallenge extends Model
{
    protected $fillable = [
        'worker_user_id', 'employer_profile_id', 'deployment_record_id', 'category', 'urgency',
        'description', 'incident_date', 'country', 'preferred_contact', 'latitude', 'longitude',
        'location_consent', 'status', 'assigned_to', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'description' => 'encrypted',
            'preferred_contact' => 'encrypted',
            'latitude' => 'encrypted',
            'longitude' => 'encrypted',
            'location_consent' => 'boolean',
            'closed_at' => 'datetime',
        ];
    }

    public function worker(): BelongsTo { return $this->belongsTo(User::class, 'worker_user_id'); }
    public function assignedOfficer(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function evidence(): HasMany { return $this->hasMany(ChallengeEvidence::class); }
    public function followups(): HasMany { return $this->hasMany(ChallengeFollowup::class); }
    public function messages(): HasMany { return $this->hasMany(ChallengeMessage::class); }
    public function assignments(): HasMany { return $this->hasMany(ChallengeAssignment::class); }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin() || $user->hasPermission('worker_challenge.view_all')) {
            return $query;
        }

        $canViewAssigned = $user->hasPermission('worker_challenge.view_assigned');
        $canViewUnassigned = $user->hasPermission('worker_challenge.view_unassigned');
        $canViewOwn = $user->hasPermission('worker_challenge.view_own');

        return $query->where(function (Builder $scope) use ($user, $canViewAssigned, $canViewUnassigned, $canViewOwn): void {
            if ($canViewAssigned) {
                $scope->where('assigned_to', $user->id)->orWhereHas('assignments', function (Builder $assignments) use ($user): void {
                    $assignments->where('assigned_to', $user->id)->whereNull('unassigned_at');
                });
            }
            if ($canViewUnassigned) {
                $scope->orWhereNull('assigned_to');
            }
            if ($canViewOwn) {
                $scope->orWhere('worker_user_id', $user->id);
            }
        });
    }
}
