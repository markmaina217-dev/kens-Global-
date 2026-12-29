<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = ['employer_profile_id', 'created_by', 'number', 'currency', 'amount', 'status', 'due_at', 'description'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'due_at' => 'date']; }
    public function employer(): BelongsTo { return $this->belongsTo(EmployerProfile::class, 'employer_profile_id'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
}
