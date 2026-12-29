<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployerInquiry extends Model
{
    protected $fillable = [
        'company_name', 'email', 'phone', 'destination_country', 'position',
        'workers_needed', 'target_start_date', 'description', 'status',
    ];
}
