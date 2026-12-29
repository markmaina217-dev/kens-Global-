<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentVerification extends Model
{
    protected $fillable = ['worker_document_id', 'verified_by', 'result', 'notes', 'verified_at'];
    protected function casts(): array { return ['verified_at' => 'datetime']; }
    public function document(): BelongsTo { return $this->belongsTo(WorkerDocument::class, 'worker_document_id'); }
}
