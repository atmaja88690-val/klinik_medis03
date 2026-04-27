<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodTestResult extends Model
{
    protected $fillable = [
        'blood_test_id', 'parameter_name', 'value',
        'unit', 'reference_min', 'reference_max', 'flag',
    ];

    protected $casts = [
        'value'         => 'decimal:3',
        'reference_min' => 'decimal:3',
        'reference_max' => 'decimal:3',
        'created_at'    => 'datetime',
    ];

    public function bloodTest(): BelongsTo
    {
        return $this->belongsTo(BloodTest::class);
    }

    public function isAbnormal(): bool
    {
        return $this->flag !== 'normal';
    }
}
