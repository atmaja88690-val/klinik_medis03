<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorSchedule extends Model
{
    protected $fillable = [
        'doctor_id', 'branch_id', 'date',
        'start_time', 'end_time', 'break_start', 'break_end',
        'slot_duration_minutes', 'buffer_minutes',
        'is_off', 'notes',
    ];

    protected $casts = [
        'date'    => 'date',
        'is_off'  => 'boolean',
        'slot_duration_minutes' => 'integer',
        'buffer_minutes'        => 'integer',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
