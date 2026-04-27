<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BloodTest extends Model
{
    protected $fillable = [
        'patient_id', 'branch_id', 'ordered_by', 'booking_id',
        'panel_type', 'status', 'lock_duration_hours',
        'scheduled_date', 'scheduled_time', 'end_time',
        'sample_taken_at', 'completed_at', 'notes',
    ];

    protected $casts = [
        'scheduled_date'      => 'date',
        'sample_taken_at'     => 'datetime',
        'completed_at'        => 'datetime',
        'lock_duration_hours' => 'decimal:1',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(BloodTestResult::class);
    }

    public function hasCriticalResults(): bool
    {
        return $this->results()
            ->whereIn('flag', ['critical_low', 'critical_high'])
            ->exists();
    }
}
