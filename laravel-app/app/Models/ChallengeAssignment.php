<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeAssignment extends Model
{
    protected $fillable = ['worker_challenge_id', 'assigned_to', 'assigned_by', 'unassigned_at'];
    protected function casts(): array { return ['unassigned_at' => 'datetime']; }
    public function challenge(): BelongsTo { return $this->belongsTo(WorkerChallenge::class, 'worker_challenge_id'); }
}
