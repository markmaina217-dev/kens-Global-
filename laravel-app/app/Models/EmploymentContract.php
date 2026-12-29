<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmploymentContract extends Model
{
    protected $fillable = ['employment_offer_id', 'private_path', 'status', 'signed_at', 'starts_on', 'ends_on'];
    protected $hidden = ['private_path'];
    protected function casts(): array { return ['signed_at' => 'datetime', 'starts_on' => 'date', 'ends_on' => 'date']; }
    public function offer(): BelongsTo { return $this->belongsTo(EmploymentOffer::class, 'employment_offer_id'); }
}
