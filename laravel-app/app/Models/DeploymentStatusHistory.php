<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeploymentStatusHistory extends Model
{
    protected $fillable = ['deployment_record_id', 'previous_status', 'new_status', 'changed_by', 'notes'];
    public function deployment(): BelongsTo { return $this->belongsTo(DeploymentRecord::class, 'deployment_record_id'); }
}
