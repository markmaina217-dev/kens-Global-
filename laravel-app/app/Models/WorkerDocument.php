<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkerDocument extends Model
{
    protected $fillable = ['worker_user_id', 'uploaded_by', 'type', 'original_name', 'private_path', 'mime_type', 'size_bytes', 'expires_at', 'verification_status'];
    protected $hidden = ['private_path'];
    protected function casts(): array { return ['expires_at' => 'date']; }
    public function worker(): BelongsTo { return $this->belongsTo(User::class, 'worker_user_id'); }
    public function verifications(): HasMany { return $this->hasMany(DocumentVerification::class); }
}
