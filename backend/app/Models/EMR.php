<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EMR extends Model
{
    protected $table = 'emrs';

    protected $fillable = [
        'patient_id',
        'booking_id',
        'iv_booking_id',
        'branch_id',
        'doctor_id',
        'visit_date',
        'subjective',
        'objective',
        'assessment',
        'plan',
        'weight_kg',
        'height_cm',
        'blood_pressure',
        'heart_rate',
        'temperature',
        'oxygen_saturation',
        'is_finalized',
        'finalized_at',
    ];
    
    protected $casts = [
        'visit_date' => 'date',
        'weight_kg' => 'decimal:2',
        'height_cm' => 'decimal:2',
        'temperature' => 'decimal:1',
        'is_finalized' => 'boolean',
        'finalized_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function ivBooking()
    {
        return $this->belongsTo(IVTherapyBooking::class, 'iv_booking_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function diagnoses()
    {
        return $this->hasMany(EMRDiagnosis::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(EMRPrescription::class);
    }

    public function attachments()
    {
        return $this->hasMany(EMRAttachment::class);
    }

    public function bmi()
    {
        if ($this->weight_kg && $this->height_cm) {
            $heightM = $this->height_cm / 100;
            return round($this->weight_kg / ($heightM * $heightM), 1);
        }
        return null;
    }
}
