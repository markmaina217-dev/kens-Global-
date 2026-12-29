<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployerProfile extends Model
{
    protected $fillable = [
        'owner_user_id', 'company_name', 'registration_number', 'country', 'address',
        'website', 'industry', 'description', 'verification_status', 'verified_by', 'verified_at',
    ];

    protected function casts(): array { return ['verified_at' => 'datetime']; }
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_user_id'); }
    public function staff(): BelongsToMany { return $this->belongsToMany(User::class, 'employer_staff')->withPivot(['position', 'invited_by', 'accepted_at'])->withTimestamps(); }
    public function jobRequests(): HasMany { return $this->hasMany(JobRequest::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
    public function documents(): HasMany { return $this->hasMany(EmployerDocument::class); }
}
