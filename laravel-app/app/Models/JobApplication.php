<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplication extends Model
{
    protected $fillable = ['job_request_id', 'worker_user_id', 'status', 'candidate_note', 'updated_by'];
    public function jobRequest(): BelongsTo { return $this->belongsTo(JobRequest::class); }
    public function worker(): BelongsTo { return $this->belongsTo(User::class, 'worker_user_id'); }
    public function interviews(): HasMany { return $this->hasMany(Interview::class); }
    public function offers(): HasMany { return $this->hasMany(EmploymentOffer::class); }
}
