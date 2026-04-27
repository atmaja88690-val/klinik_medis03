<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingLock extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'branch_id', 'service_type', 'resource_id',
        'date', 'start_time', 'end_time',
        'patient_id', 'expires_at', 'created_at',
    ];

    protected $casts = [
        'date'       => 'date',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
    
    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }
}
