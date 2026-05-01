<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerformanceLog extends Model
{
    protected $fillable = [
        'test_type',
        'total_requests',
        'total_time_ms',
        'average_time_ms',
        'storage_bytes',
    ];
}
