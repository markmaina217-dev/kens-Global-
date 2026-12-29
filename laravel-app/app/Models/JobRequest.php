<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobRequest extends Model
{
    protected $fillable = [
        'employer_profile_id', 'created_by', 'title', 'description', 'requirements', 'workers_needed',
        'country', 'location', 'salary_min', 'salary_max', 'currency', 'contract_months', 'benefits',
        'preferred_deployment_date', 'status', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['requirements' => 'array', 'benefits' => 'array', 'preferred_deployment_date' => 'date', 'reviewed_at' => 'datetime'];
    }

    public function employer(): BelongsTo { return $this->belongsTo(EmployerProfile::class, 'employer_profile_id'); }
    public function applications(): HasMany { return $this->hasMany(JobApplication::class); }
}
