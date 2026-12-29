<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeploymentRecord extends Model
{
    protected $fillable = [
        'worker_user_id', 'employer_profile_id', 'job_request_id', 'employment_contract_id',
        'destination_country', 'status', 'medical_date', 'police_clearance_date',
        'visa_submitted_at', 'visa_approved_at', 'flight_date', 'arrival_date', 'managed_by',
    ];

    protected function casts(): array
    {
        return ['medical_date' => 'date', 'police_clearance_date' => 'date', 'visa_submitted_at' => 'date', 'visa_approved_at' => 'date', 'flight_date' => 'date', 'arrival_date' => 'date'];
    }

    public function worker(): BelongsTo { return $this->belongsTo(User::class, 'worker_user_id'); }
    public function employer(): BelongsTo { return $this->belongsTo(EmployerProfile::class, 'employer_profile_id'); }
    public function statusHistory(): HasMany { return $this->hasMany(DeploymentStatusHistory::class); }
}
