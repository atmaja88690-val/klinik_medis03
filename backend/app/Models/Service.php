<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'code', 'name', 'service_type',
        'lock_duration_hours', 'price', 'description',
        'requires_blood_test', 'is_active',
    ];

    protected $casts = [
        'lock_duration_hours' => 'decimal:1',
        'price'               => 'decimal:2',
        'requires_blood_test' => 'boolean',
        'is_active'           => 'boolean',
    ];

    public function isIVTherapy(): bool
    {
        return $this->service_type === 'iv_therapy';
    }
    
    public function isBloodTest(): bool
    {
        return $this->service_type === 'blood_test';
    }
}
