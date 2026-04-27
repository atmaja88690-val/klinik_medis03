<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    protected $fillable = [
        'user_id', 'str_number', 'specialization',
        'consultation_fee', 'bio', 'is_active',
    ];

    protected $casts = [
        'consultation_fee' => 'decimal:2',
        'is_active'        => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function emrs(): HasMany
    {
        return $this->hasMany(EMR::class);
    }

    public function getNameAttribute(): string
    {
        return $this->user->name ?? '';
    }
}
