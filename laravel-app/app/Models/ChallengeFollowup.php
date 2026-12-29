<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeFollowup extends Model
{
    protected $fillable = ['worker_challenge_id', 'created_by', 'kind', 'content', 'worker_visible', 'follow_up_at'];
    protected function casts(): array { return ['content' => 'encrypted', 'worker_visible' => 'boolean', 'follow_up_at' => 'datetime']; }
    public function challenge(): BelongsTo { return $this->belongsTo(WorkerChallenge::class, 'worker_challenge_id'); }
}
