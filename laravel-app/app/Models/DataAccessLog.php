<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataAccessLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['actor_id', 'resource_type', 'resource_id', 'purpose', 'ip_address', 'accessed_at'];
    protected function casts(): array { return ['accessed_at' => 'datetime']; }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
}
