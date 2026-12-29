<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecruitmentPartner extends Model
{
    protected $fillable = ['owner_user_id', 'organization_name', 'country', 'license_number', 'verification_status'];
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_user_id'); }
}
