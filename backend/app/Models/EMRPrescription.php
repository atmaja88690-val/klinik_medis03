<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EMRPrescription extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'emr_id', 'medication_name', 'dosage',
        'frequency', 'duration', 'notes',
    ];

    public function emr(): BelongsTo
    {
        return $this->belongsTo(EMR::class);
    }
}
