<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'shift_id',
        'date',
        'clock_in',
        'clock_in_lat',
        'clock_in_lng',
        'clock_in_distance_meters',
        'clock_in_photo_path',
        'clock_out',
        'clock_out_lat',
        'clock_out_lng',
        'clock_out_distance_meters',
        'clock_out_photo_path',
        'late_minutes',
        'status',
        'ip_address',
        'device_hash',
        'is_suspicious',
        'suspicious_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'late_minutes' => 'integer',
            'clock_in_lat' => 'float',
            'clock_in_lng' => 'float',
            'clock_in_distance_meters' => 'integer',
            'clock_out_lat' => 'float',
            'clock_out_lng' => 'float',
            'clock_out_distance_meters' => 'integer',
            'is_suspicious' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
