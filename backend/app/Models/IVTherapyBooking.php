<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class IVTherapyBooking extends Model
{
    protected $fillable = [
        'booking_code', 'patient_id', 'branch_id', 'chair_id', 'service_id',
        'booking_date', 'start_time', 'end_time', 'lock_duration_hours',
        'status', 'blood_test_id', 'is_cleared', 'cleared_by', 'cleared_at',
        'notes', 'created_by', 'cancelled_at', 'cancel_reason',
    ];

    protected $casts = [
        'booking_date'        => 'date',
        'lock_duration_hours' => 'decimal:1',
        'is_cleared'          => 'boolean',
        'cleared_at'          => 'datetime',
        'cancelled_at'        => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function chair(): BelongsTo
    {
        return $this->belongsTo(IVTherapyChair::class, 'chair_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function bloodTest(): HasOne
    {
        return $this->hasOne(BloodTest::class);
    }

    public function clearedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleared_by');
    }

    public function emr(): HasOne
    {
        return $this->hasOne(EMR::class, 'iv_booking_id');
    }
    
    public function isActive(): bool
    {
        return in_array($this->status, ['pending', 'confirmed', 'in_progress']);
    }
}
