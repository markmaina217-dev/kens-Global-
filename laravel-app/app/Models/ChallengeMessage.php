<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeMessage extends Model
{
    protected $fillable = ['worker_challenge_id', 'sender_id', 'body', 'worker_visible', 'read_at'];
    protected function casts(): array { return ['body' => 'encrypted', 'worker_visible' => 'boolean', 'read_at' => 'datetime']; }
    public function challenge(): BelongsTo { return $this->belongsTo(WorkerChallenge::class, 'worker_challenge_id'); }
}
