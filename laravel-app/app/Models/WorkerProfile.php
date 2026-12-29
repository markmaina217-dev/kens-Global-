<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkerProfile extends Model
{
    protected $fillable = [
        'user_id', 'date_of_birth', 'nationality', 'country_of_residence', 'phone',
        'next_of_kin_name', 'next_of_kin_phone', 'passport_number', 'passport_expires_at', 'education', 'skills', 'experience',
        'languages', 'completion_percent', 'status',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'passport_expires_at' => 'date',
            'next_of_kin_name' => 'encrypted',
            'next_of_kin_phone' => 'encrypted',
            'passport_number' => 'encrypted',
            'skills' => 'array',
            'experience' => 'array',
            'languages' => 'array',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function documents(): HasMany { return $this->hasMany(WorkerDocument::class, 'worker_user_id', 'user_id'); }
    public function applications(): HasMany { return $this->hasMany(JobApplication::class, 'worker_user_id', 'user_id'); }
    public function deployments(): HasMany { return $this->hasMany(DeploymentRecord::class, 'worker_user_id', 'user_id'); }
}
