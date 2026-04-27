# BSI Clinic — Skema Database MySQL (Migrasi Lengkap)

> **Database:** MySQL 8.0 | **Charset:** utf8mb4 | **Collation:** utf8mb4_unicode_ci

---

## Urutan Migrasi

```
2024_01_01_create_branches_table
2024_01_02_create_patients_table
2024_01_03_create_users_table
2024_01_04_create_doctors_table
2024_01_05_create_employees_table
2024_01_06_create_services_table
2024_01_07_create_doctor_schedules_table
2024_01_08_create_slots_table
2024_01_09_create_bookings_table
2024_01_10_create_booking_locks_table
2024_01_11_create_iv_therapy_chairs_table
2024_01_12_create_iv_therapy_bookings_table
2024_01_13_create_blood_tests_table
2024_01_14_create_blood_test_results_table
2024_01_15_create_emrs_table
2024_01_16_create_emr_diagnoses_table
2024_01_17_create_emr_prescriptions_table
2024_01_18_create_emr_attachments_table
2024_01_19_create_vital_signs_table
2024_01_20_create_notifications_table
2024_01_21_create_audit_logs_table
2024_01_22_create_employee_schedules_table
```

---

## Migration Files

### `2024_01_01_create_branches_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();           // JMB, CGU, UBD
            $table->string('name', 100);
            $table->string('city', 100);
            $table->text('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->unsignedTinyInteger('iv_chair_count')->default(6);
            $table->time('open_time')->default('08:00:00');
            $table->time('close_time')->default('20:00:00');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
```

---

### `2024_01_02_create_patients_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('medical_record_no', 20)->unique(); // BSI-JMB-2024-00001
            $table->string('password', 255);                   // bcrypt
            $table->foreignId('branch_id')->constrained('branches');
            $table->string('nik', 20)->unique()->nullable();
            $table->string('name', 150);
            $table->date('date_of_birth');
            $table->enum('gender', ['male', 'female']);
            $table->enum('blood_type', ['A', 'B', 'AB', 'O', 'unknown'])->default('unknown');
            $table->string('phone', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('emergency_contact', 150)->nullable();
            $table->string('emergency_phone', 20)->nullable();
            $table->json('allergies')->nullable();           // Array string alergi
            $table->json('chronic_conditions')->nullable();  // Riwayat penyakit kronis
            $table->string('photo', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
```

---

### `2024_01_03_create_users_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches'); // NULL = superadmin
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->string('password', 255);
            $table->enum('role', ['superadmin', 'admin', 'doctor', 'nurse', 'staff']);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
```

---

### `2024_01_04_create_doctors_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('str_number', 50)->nullable();    // Nomor STR
            $table->string('specialization', 100)->nullable();
            $table->decimal('consultation_fee', 12, 2)->nullable();
            $table->text('bio')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
```

---

### `2024_01_05_create_employees_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('branch_id')->constrained('branches');
            $table->string('employee_id', 20)->unique()->nullable(); // ID karyawan
            $table->string('position', 100)->nullable();
            $table->date('join_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
```

---

### `2024_01_06_create_services_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();  // IV_THERAPY, BSI_SIGNATURE, BLOOD_TEST
            $table->string('name', 150);
            $table->enum('service_type', ['consultation', 'iv_therapy', 'blood_test', 'signature']);
            $table->decimal('lock_duration_hours', 3, 1); // Lock duration per layanan
            $table->decimal('price', 12, 2)->nullable();
            $table->text('description')->nullable();
            $table->boolean('requires_blood_test')->default(false); // Pre-screening wajib
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
```

---

### `2024_01_07_create_doctor_schedules_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors');
            $table->foreignId('branch_id')->constrained('branches');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->unsignedTinyInteger('slot_duration_minutes')->default(30);
            $table->unsignedTinyInteger('buffer_minutes')->default(10);
            $table->boolean('is_off')->default(false);     // Cuti/libur
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['doctor_id', 'branch_id', 'date'], 'uq_doctor_branch_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_schedules');
    }
};
```

---

### `2024_01_08_create_slots_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors');
            $table->foreignId('branch_id')->constrained('branches');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('status', ['available', 'booked', 'locked', 'blocked'])->default('available');
            $table->timestamps();

            $table->index(['doctor_id', 'branch_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slots');
    }
};
```

---

### `2024_01_09_create_bookings_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 20)->unique();    // BSI-JMB-20240101-0001
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('doctor_id')->constrained('doctors');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('service_id')->constrained('services');
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');                        // start_time + lock_duration
            $table->decimal('lock_duration_hours', 3, 1);   // 2.0 untuk Signature/Blood
            $table->enum('status', [
                'pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'no_show'
            ])->default('pending');
            $table->text('notes')->nullable();               // Keluhan/keperluan
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users'); // NULL = pasien sendiri
            $table->timestamps();

            $table->index(['doctor_id', 'branch_id', 'booking_date']);
            $table->index(['patient_id', 'booking_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
```

---

### `2024_01_10_create_booking_locks_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_locks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches');
            $table->enum('service_type', ['booking', 'iv_therapy']);
            $table->unsignedBigInteger('resource_id');       // doctor_id atau chair_id
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->foreignId('patient_id')->nullable()->constrained('patients');
            $table->timestamp('expires_at');                 // TTL 5 menit
            $table->timestamp('created_at')->nullable();

            $table->index(
                ['service_type', 'resource_id', 'date', 'start_time', 'end_time'],
                'idx_lock_resource'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_locks');
    }
};
```

---

### `2024_01_11_create_iv_therapy_chairs_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iv_therapy_chairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches');
            $table->string('chair_number', 10);              // K-1, K-2, ...
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'chair_number'], 'uq_chair_branch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iv_therapy_chairs');
    }
};
```

---

### `2024_01_12_create_iv_therapy_bookings_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iv_therapy_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 20)->unique();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('chair_id')->constrained('iv_therapy_chairs');
            $table->foreignId('service_id')->constrained('services');
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');                        // start_time + 1.5 jam
            $table->decimal('lock_duration_hours', 3, 1)->default(1.5);
            $table->enum('status', [
                'pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show'
            ])->default('pending');
            // Pre-screening blood test
            $table->foreignId('blood_test_id')->nullable()->constrained('blood_tests');
            $table->boolean('is_cleared')->default(false);   // Pre-IV clearance oleh dokter
            $table->foreignId('cleared_by')->nullable()->constrained('users');
            $table->timestamp('cleared_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'booking_date', 'start_time', 'end_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iv_therapy_bookings');
    }
};
```

---

### `2024_01_13_create_blood_tests_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('ordered_by')->constrained('users');  // doctor user_id
            $table->foreignId('booking_id')->nullable()->constrained('bookings');
            $table->enum('panel_type', ['cbc', 'metabolic', 'renal', 'liver', 'vitamin', 'inflammation', 'full']);
            $table->enum('status', ['ordered', 'sample_taken', 'processing', 'completed'])->default('ordered');
            $table->decimal('lock_duration_hours', 3, 1)->default(2.0);
            $table->date('scheduled_date');
            $table->time('scheduled_time');
            $table->time('end_time');                        // scheduled_time + 2 jam
            $table->timestamp('sample_taken_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_tests');
    }
};
```

---

### `2024_01_14_create_blood_test_results_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_test_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blood_test_id')->constrained('blood_tests');
            $table->string('parameter_name', 100);   // HGB, WBC, PLT, ...
            $table->decimal('value', 10, 3)->nullable();
            $table->string('unit', 30)->nullable();
            $table->decimal('reference_min', 10, 3)->nullable();
            $table->decimal('reference_max', 10, 3)->nullable();
            $table->enum('flag', ['normal', 'low', 'high', 'critical_low', 'critical_high'])->default('normal');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_test_results');
    }
};
```

---

### `2024_01_15_create_emrs_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emrs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('booking_id')->nullable()->constrained('bookings');
            $table->foreignId('iv_booking_id')->nullable()->constrained('iv_therapy_bookings');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('doctor_id')->constrained('doctors');
            $table->date('visit_date');
            // SOAP Notes
            $table->text('subjective')->nullable();          // Keluhan pasien
            $table->text('objective')->nullable();           // Pemeriksaan fisik
            $table->text('assessment')->nullable();          // Penilaian/diagnosis
            $table->text('plan')->nullable();                // Rencana terapi
            // Vital signs (denormalized untuk performa)
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('height_cm', 5, 2)->nullable();
            $table->string('blood_pressure', 10)->nullable(); // 120/80
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedTinyInteger('oxygen_saturation')->nullable();
            // Status
            $table->boolean('is_finalized')->default(false);
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emrs');
    }
};
```

---

### `2024_01_16_create_emr_diagnoses_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emr_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emr_id')->constrained('emrs')->cascadeOnDelete();
            $table->string('icd10_code', 10)->nullable();
            $table->string('description', 255);
            $table->boolean('is_primary')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emr_diagnoses');
    }
};
```

---

### `2024_01_17_create_emr_prescriptions_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emr_prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emr_id')->constrained('emrs')->cascadeOnDelete();
            $table->string('medication_name', 150);
            $table->string('dosage', 100)->nullable();
            $table->string('frequency', 100)->nullable();
            $table->string('duration', 100)->nullable();
            $table->text('notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emr_prescriptions');
    }
};
```

---

### `2024_01_18_create_emr_attachments_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emr_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emr_id')->constrained('emrs')->cascadeOnDelete();
            $table->enum('file_type', ['lab_result', 'radiology', 'photo', 'document', 'other']);
            $table->string('file_path', 255);
            $table->string('file_name', 255)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emr_attachments');
    }
};
```

---

### `2024_01_19_create_vital_signs_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vital_signs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emr_id')->constrained('emrs')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients');
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('height_cm', 5, 2)->nullable();
            $table->string('blood_pressure', 10)->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedTinyInteger('oxygen_saturation')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vital_signs');
    }
};
```

---

### `2024_01_20_create_notifications_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->string('title', 150);
            $table->text('body');
            $table->string('type', 50)->nullable(); // booking_created, reminder, result_available
            $table->json('data')->nullable();        // Payload tambahan (booking_id, dll)
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
```

---

### `2024_01_21_create_audit_logs_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('action', 50);          // created, updated, deleted, login, etc.
            $table->string('model_type', 100);     // App\Models\Booking, etc.
            $table->unsignedBigInteger('model_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['model_type', 'model_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
```

---

### `2024_01_22_create_employee_schedules_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees');
            $table->foreignId('branch_id')->constrained('branches');
            $table->date('date');
            $table->enum('shift_type', ['morning', 'afternoon', 'night', 'off']);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'date'], 'uq_emp_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_schedules');
    }
};
```

---

## SQL Raw (Referensi)

```sql
-- Seed awal branches
INSERT INTO branches (code, name, city, iv_chair_count, open_time, close_time, is_active, created_at, updated_at) VALUES
  ('JMB', 'BSI Jimbaran', 'Jimbaran', 6,  '08:00:00', '20:00:00', 1, NOW(), NOW()),
  ('CGU', 'BSI Canggu',   'Canggu',   11, '08:00:00', '20:00:00', 1, NOW(), NOW()),
  ('UBD', 'BSI Ubud',     'Ubud',     6,  '08:00:00', '20:00:00', 1, NOW(), NOW());

-- Seed awal services
INSERT INTO services (code, name, service_type, lock_duration_hours, requires_blood_test, is_active, created_at, updated_at) VALUES
  ('BSI_SIGNATURE', 'BSI Signature',   'signature',    2.0, 1, 1, NOW(), NOW()),
  ('BLOOD_TEST',    'Blood Test',       'blood_test',   2.0, 0, 1, NOW(), NOW()),
  ('IV_MYERS',      'IV Myers Cocktail','iv_therapy',   1.5, 1, 1, NOW(), NOW()),
  ('IV_VITC',       'IV Vitamin C',     'iv_therapy',   1.5, 1, 1, NOW(), NOW()),
  ('IV_GLUTATHIONE','IV Glutathione',   'iv_therapy',   1.5, 1, 1, NOW(), NOW()),
  ('CONSULTATION',  'Konsultasi Dokter','consultation', 0.5, 0, 1, NOW(), NOW());
```
