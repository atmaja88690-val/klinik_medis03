<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EMRDiagnosis extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'emr_id', 'icd10_code', 'description', 'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    public function emr(): BelongsTo
    {
        return $this->belongsTo(EMR::class);
    }
}
