<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    protected $fillable = [
        'medical_record_no',
        'password',
        'branch_id',
        'nik',
        'name',
        'date_of_birth',
        'gender',
        'blood_type',
        'phone',
        'email',
        'address',
        'emergency_contact',
        'emergency_phone',
        'allergies',
        'chronic_conditions',
        'photo',
        'is_active',
        'last_login_at',      
    ];

    protected $hidden = ['password'];

    protected $casts = [
        'date_of_birth' => 'date',
        'allergies' => 'array',
        'chronic_conditions' => 'array',
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function branch(): BelongsTo {
        return $this->belongsTo(Branch::class);
    }

    public function bookings(): HasMany {
        return $this->hasMany(Booking::class);
    }

    public function ivTherapyBookings(): HasMany {
        return $this->hasMany(IVTherapyBooking::class);
    }
    
    public function bloodTests(): HasMany {
        return $this->hasMany(BloodTest::class);
    }
    
    public function emrs(): HasMany {
        return $this->hasMany(EMR::class);
    }
    
    public function notifications(): HasMany {
        return $this->hasMany(Notification::class);
    }
    
    /**
     * Scope pasien aktif di cabang tertentu.
     */
    public function scopeActiveBranch($query, int $branchId)
    {
        return $query->where('branch_id', $branchId)->where('is_active', true);
    }
}
