<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeEscalation extends Model
{
    protected $fillable = ['worker_challenge_id', 'created_by', 'target_organization', 'summary', 'status', 'acknowledged_at', 'resolved_at'];
    protected function casts(): array { return ['summary' => 'encrypted', 'acknowledged_at' => 'datetime', 'resolved_at' => 'datetime']; }
    public function challenge(): BelongsTo { return $this->belongsTo(WorkerChallenge::class, 'worker_challenge_id'); }
}
