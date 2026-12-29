<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeEvidence extends Model
{
    protected $fillable = ['worker_challenge_id', 'uploaded_by', 'private_path', 'original_name', 'mime_type', 'size_bytes'];
    protected $hidden = ['private_path'];
    public function challenge(): BelongsTo { return $this->belongsTo(WorkerChallenge::class, 'worker_challenge_id'); }
}
