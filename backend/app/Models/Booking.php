<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'booking_code', 'patient_id', 'doctor_id', 'branch_id', 'service_id',
        'booking_date', 'start_time', 'end_time', 'lock_duration_hours',
        'status', 'notes', 'cancelled_at', 'cancel_reason', 'created_by',
    ];

    protected $casts = [
        'booking_date'         => 'date',
        'lock_duration_hours'  => 'decimal:1',
        'cancelled_at'         => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function emr(): HasOne
    {
        return $this->hasOne(EMR::class);
    }

    public function bloodTest(): HasOne
    {
        return $this->hasOne(BloodTest::class);
    }

    public function isActive(): bool
    {
        return !in_array($this->status, ['cancelled', 'no_show', 'completed']);
    }
    
    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'])
            && $this->booking_date->gt(now()->addDay());
    }
}
