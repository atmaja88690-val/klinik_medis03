# BSI Clinic — Eloquent Models

> Semua model berada di `app/Models/`

---

## `Branch.php`

```php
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
        'is_active'      => 'boolean',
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
```

---

## `Patient.php`

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Authenticatable
{
    protected $fillable = [
        'medical_record_no', 'password', 'branch_id',
        'nik', 'name', 'date_of_birth', 'gender', 'blood_type',
        'phone', 'email', 'address',
        'emergency_contact', 'emergency_phone',
        'allergies', 'chronic_conditions',
        'photo', 'is_active', 'last_login_at',
    ];

    protected $hidden = ['password'];

    protected $casts = [
        'date_of_birth'     => 'date',
        'allergies'         => 'array',
        'chronic_conditions'=> 'array',
        'is_active'         => 'boolean',
        'last_login_at'     => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function ivTherapyBookings(): HasMany
    {
        return $this->hasMany(IVTherapyBooking::class);
    }

    public function bloodTests(): HasMany
    {
        return $this->hasMany(BloodTest::class);
    }

    public function emrs(): HasMany
    {
        return $this->hasMany(EMR::class);
    }

    public function notifications(): HasMany
    {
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
```

---

## `User.php`

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    protected $fillable = [
        'branch_id', 'name', 'email', 'password', 'role', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isDoctor(): bool
    {
        return $this->role === 'doctor';
    }

    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles);
    }

    /**
     * Scope user aktif dengan role tertentu.
     */
    public function scopeRole($query, string $role)
    {
        return $query->where('role', $role)->where('is_active', true);
    }
}
```

---

## `Doctor.php`

```php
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

    /**
     * Nama dokter dari relasi User.
     */
    public function getNameAttribute(): string
    {
        return $this->user->name ?? '';
    }
}
```

---

## `Employee.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'employee_id',
        'position', 'join_date', 'is_active',
    ];

    protected $casts = [
        'join_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(EmployeeSchedule::class);
    }
}
```

---

## `DoctorSchedule.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorSchedule extends Model
{
    protected $fillable = [
        'doctor_id', 'branch_id', 'date',
        'start_time', 'end_time', 'break_start', 'break_end',
        'slot_duration_minutes', 'buffer_minutes',
        'is_off', 'notes',
    ];

    protected $casts = [
        'date'    => 'date',
        'is_off'  => 'boolean',
        'slot_duration_minutes' => 'integer',
        'buffer_minutes'        => 'integer',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
```

---

## `Booking.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'booking_code', 'patient_id', 'doctor_id', 'branch_id', 'service_id',
        'booking_date', 'start_time', 'end_time', 'lock_duration_hours',
        'status', 'notes', 'cancelled_at', 'cancel_reason', 'created_by',
    ];

    protected $casts = [
        'booking_date'         => 'date',
        'lock_duration_hours'  => 'decimal:1',
        'cancelled_at'         => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function emr(): HasOne
    {
        return $this->hasOne(EMR::class);
    }

    public function bloodTest(): HasOne
    {
        return $this->hasOne(BloodTest::class);
    }

    public function isActive(): bool
    {
        return !in_array($this->status, ['cancelled', 'no_show', 'completed']);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'])
            && $this->booking_date->gt(now()->addDay());
    }
}
```

---

## `BookingLock.php`

```php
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

    /**
     * Scope: lock aktif (belum expire).
     */
    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }
}
```

---

## `IVTherapyChair.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IVTherapyChair extends Model
{
    protected $fillable = [
        'branch_id', 'chair_number', 'is_active', 'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(IVTherapyBooking::class, 'chair_id');
    }
}
```

---

## `IVTherapyBooking.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class IVTherapyBooking extends Model
{
    protected $fillable = [
        'booking_code', 'patient_id', 'branch_id', 'chair_id', 'service_id',
        'booking_date', 'start_time', 'end_time', 'lock_duration_hours',
        'status', 'blood_test_id', 'is_cleared', 'cleared_by', 'cleared_at',
        'notes', 'created_by', 'cancelled_at', 'cancel_reason',
    ];

    protected $casts = [
        'booking_date'        => 'date',
        'lock_duration_hours' => 'decimal:1',
        'is_cleared'          => 'boolean',
        'cleared_at'          => 'datetime',
        'cancelled_at'        => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function chair(): BelongsTo
    {
        return $this->belongsTo(IVTherapyChair::class, 'chair_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function bloodTest(): BelongsTo
    {
        return $this->belongsTo(BloodTest::class);
    }

    public function clearedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleared_by');
    }

    public function emr(): HasOne
    {
        return $this->hasOne(EMR::class, 'iv_booking_id');
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['pending', 'confirmed', 'in_progress']);
    }
}
```

---

## `Service.php`

```php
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
```

---

## `BloodTest.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BloodTest extends Model
{
    protected $fillable = [
        'patient_id', 'branch_id', 'ordered_by', 'booking_id',
        'panel_type', 'status', 'lock_duration_hours',
        'scheduled_date', 'scheduled_time', 'end_time',
        'sample_taken_at', 'completed_at', 'notes',
    ];

    protected $casts = [
        'scheduled_date'      => 'date',
        'sample_taken_at'     => 'datetime',
        'completed_at'        => 'datetime',
        'lock_duration_hours' => 'decimal:1',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(BloodTestResult::class);
    }

    public function hasCriticalResults(): bool
    {
        return $this->results()
            ->whereIn('flag', ['critical_low', 'critical_high'])
            ->exists();
    }
}
```

---

## `BloodTestResult.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodTestResult extends Model
{
    public $timestamps = false;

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
```

---

## `EMR.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EMR extends Model
{
    protected $table = 'emrs';

    protected $fillable = [
        'patient_id', 'booking_id', 'iv_booking_id', 'branch_id', 'doctor_id',
        'visit_date',
        'subjective', 'objective', 'assessment', 'plan',
        'weight_kg', 'height_cm', 'blood_pressure',
        'heart_rate', 'temperature', 'oxygen_saturation',
        'is_finalized', 'finalized_at',
    ];

    protected $casts = [
        'visit_date'    => 'date',
        'weight_kg'     => 'decimal:2',
        'height_cm'     => 'decimal:2',
        'temperature'   => 'decimal:1',
        'is_finalized'  => 'boolean',
        'finalized_at'  => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function ivBooking(): BelongsTo
    {
        return $this->belongsTo(IVTherapyBooking::class, 'iv_booking_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(EMRDiagnosis::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(EMRPrescription::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(EMRAttachment::class);
    }

    public function bmi(): ?float
    {
        if ($this->weight_kg && $this->height_cm) {
            $heightM = $this->height_cm / 100;
            return round($this->weight_kg / ($heightM * $heightM), 1);
        }
        return null;
    }
}
```

---

## `EMRDiagnosis.php`

```php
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
```

---

## `EMRPrescription.php`

```php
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
```

---

## `EMRAttachment.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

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
```

---

## `Notification.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'patient_id', 'title', 'body', 'type',
        'data', 'is_read', 'read_at',
    ];

    protected $casts = [
        'data'    => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function markAsRead(): void
    {
        $this->update(['is_read' => true, 'read_at' => now()]);
    }
}
```

---

## `AuditLog.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'action', 'model_type', 'model_id',
        'old_values', 'new_values', 'ip_address', 'user_agent', 'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```
