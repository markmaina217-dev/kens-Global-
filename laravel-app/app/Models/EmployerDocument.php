<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployerDocument extends Model
{
    protected $fillable = ['employer_profile_id', 'uploaded_by', 'type', 'original_name', 'private_path', 'mime_type', 'size_bytes', 'verification_status', 'verified_by', 'verified_at'];
    protected $hidden = ['private_path'];
    protected function casts(): array { return ['verified_at' => 'datetime']; }
    public function employer(): BelongsTo { return $this->belongsTo(EmployerProfile::class, 'employer_profile_id'); }
}
