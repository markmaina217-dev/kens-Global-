<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EmploymentOffer extends Model
{
    protected $fillable = ['job_application_id', 'issued_by', 'salary', 'currency', 'contract_months', 'terms', 'expires_at', 'responded_at', 'status'];
    protected function casts(): array { return ['salary' => 'decimal:2', 'terms' => 'array', 'expires_at' => 'datetime', 'responded_at' => 'datetime']; }
    public function application(): BelongsTo { return $this->belongsTo(JobApplication::class, 'job_application_id'); }
    public function contract(): HasOne { return $this->hasOne(EmploymentContract::class); }
}
