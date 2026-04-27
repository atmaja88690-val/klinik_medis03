<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    protected $fillable = [
        'code', 'name', 'city', 'address', 'phone',
        'iv_chair_count', 'open_time', 'close_time', 'is_active',
    ];

    protected $casts = [
        'iv_chair_count' => 'integer',
        'is_active' => 'boolean',
    ];

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }
    
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
    
    public function doctors(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }
    
    public function ivTherapyChairs(): HasMany
    {
        return $this->hasMany(IVTherapyChair::class);
    }
    
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
    
    public function ivTherapyBookings(): HasMany
    {
        return $this->hasMany(IVTherapyBooking::class);
    }
}
