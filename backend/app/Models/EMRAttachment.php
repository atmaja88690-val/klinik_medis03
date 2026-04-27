<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EMRAttachment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'emr_id', 'file_type', 'file_path', 'file_name',
        'file_size', 'uploaded_by', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function emr(): BelongsTo
    {
        return $this->belongsTo(EMR::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return Storage::url($this->file_path);
    }
}
