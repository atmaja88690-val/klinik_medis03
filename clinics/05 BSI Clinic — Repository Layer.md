# BSI Clinic — Repository Layer

> Semua repository berada di `app/Repositories/`

---

## `BookingRepository.php`

```php
<?php

namespace App\Repositories;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class BookingRepository
{
    /**
     * Ambil booking pasien dengan filter dan pagination.
     */
    public function getPatientBookings(int $patientId, array $filters = []): LengthAwarePaginator
    {
        $query = Booking::with(['doctor.user', 'branch', 'service'])
            ->where('patient_id', $patientId)
            ->orderByDesc('booking_date');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('booking_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('booking_date', '<=', $filters['date_to']);
        }

        return $query->paginate(15);
    }

    /**
     * Ambil booking per cabang untuk tanggal tertentu (admin dashboard).
     */
    public function getBranchBookingsByDate(int $branchId, string $date): Collection
    {
        return Booking::with(['patient', 'doctor.user', 'service'])
            ->where('branch_id', $branchId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled'])
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Ambil booking yang akan datang dalam N jam ke depan.
     */
    public function getUpcomingBookings(int $branchId, int $hours = 2): Collection
    {
        $now   = Carbon::now();
        $until = $now->copy()->addHours($hours);

        return Booking::with(['patient', 'doctor.user', 'service'])
            ->where('branch_id', $branchId)
            ->where('booking_date', $now->toDateString())
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('start_time', '>=', $now->format('H:i:s'))
            ->where('start_time', '<=', $until->format('H:i:s'))
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Hitung statistik booking hari ini per cabang.
     */
    public function getTodayStats(int $branchId): array
    {
        $today = Carbon::today()->toDateString();

        $query = Booking::where('branch_id', $branchId)->where('booking_date', $today);

        return [
            'total'      => (clone $query)->whereNotIn('status', ['cancelled'])->count(),
            'pending'    => (clone $query)->where('status', 'pending')->count(),
            'confirmed'  => (clone $query)->where('status', 'confirmed')->count(),
            'checked_in' => (clone $query)->where('status', 'checked_in')->count(),
            'completed'  => (clone $query)->where('status', 'completed')->count(),
            'no_show'    => (clone $query)->where('status', 'no_show')->count(),
            'cancelled'  => (clone $query)->where('status', 'cancelled')->count(),
        ];
    }

    /**
     * Cari booking berdasarkan booking_code atau nama pasien.
     */
    public function search(int $branchId, string $keyword): Collection
    {
        return Booking::with(['patient', 'doctor.user', 'service'])
            ->where('branch_id', $branchId)
            ->where(function ($q) use ($keyword) {
                $q->where('booking_code', 'like', "%{$keyword}%")
                  ->orWhereHas('patient', fn($p) => $p->where('name', 'like', "%{$keyword}%")
                      ->orWhere('medical_record_no', 'like', "%{$keyword}%")
                  );
            })
            ->orderByDesc('booking_date')
            ->limit(20)
            ->get();
    }

    /**
     * Temukan booking berdasarkan ID dengan eager loading.
     */
    public function findWithRelations(int $id): ?Booking
    {
        return Booking::with([
            'patient',
            'doctor.user',
            'branch',
            'service',
            'emr.diagnoses',
            'emr.prescriptions',
            'bloodTest.results',
        ])->find($id);
    }
}
```

---

## `PatientRepository.php`

```php
<?php

namespace App\Repositories;

use App\Models\Patient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PatientRepository
{
    /**
     * Daftar pasien dengan filter dan pagination.
     */
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Patient::with('branch')->orderBy('name');

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['search'])) {
            $q = $filters['search'];
            $query->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                      ->orWhere('medical_record_no', 'like', "%{$q}%")
                      ->orWhere('phone', 'like', "%{$q}%")
                      ->orWhere('nik', 'like', "%{$q}%");
            });
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->paginate($perPage);
    }

    /**
     * Temukan pasien dengan seluruh relasi medis.
     */
    public function findWithMedicalHistory(int $id): ?Patient
    {
        return Patient::with([
            'branch',
            'bookings' => fn($q) => $q->with(['doctor.user', 'service'])->orderByDesc('booking_date')->limit(10),
            'ivTherapyBookings' => fn($q) => $q->with(['service', 'chair'])->orderByDesc('booking_date')->limit(10),
            'bloodTests' => fn($q) => $q->with('results')->orderByDesc('scheduled_date')->limit(5),
            'emrs' => fn($q) => $q->with(['diagnoses', 'prescriptions', 'doctor.user'])->orderByDesc('visit_date')->limit(10),
        ])->find($id);
    }

    /**
     * Cari pasien berdasarkan no. rekam medis (untuk login JWT).
     */
    public function findByMedicalRecordNo(string $mrn): ?Patient
    {
        return Patient::where('medical_record_no', $mrn)
            ->where('is_active', true)
            ->with('branch')
            ->first();
    }
}
```

---

## `SlotRepository.php`

```php
<?php

namespace App\Repositories;

use App\Models\DoctorSchedule;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Collection;

class SlotRepository
{
    /**
     * Ambil jadwal dokter aktif untuk range tanggal.
     */
    public function getDoctorSchedules(int $doctorId, int $branchId, string $dateFrom, string $dateTo): Collection
    {
        return DoctorSchedule::where('doctor_id', $doctorId)
            ->where('branch_id', $branchId)
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->where('is_off', false)
            ->orderBy('date')
            ->get();
    }

    /**
     * Ambil semua dokter aktif di cabang tertentu.
     */
    public function getActiveDoctorsByBranch(int $branchId): Collection
    {
        return Doctor::with('user')
            ->where('is_active', true)
            ->whereHas('user', fn($q) => $q->where('branch_id', $branchId)->where('is_active', true))
            ->orWhereHas('schedules', fn($q) => $q->where('branch_id', $branchId)
                ->where('date', '>=', now()->toDateString())
            )
            ->get();
    }

    /**
     * Cek apakah dokter memiliki jadwal di tanggal tertentu.
     */
    public function hasSchedule(int $doctorId, int $branchId, string $date): bool
    {
        return DoctorSchedule::where('doctor_id', $doctorId)
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('is_off', false)
            ->exists();
    }
}
```

---

## `IVTherapyRepository.php`

```php
<?php

namespace App\Repositories;

use App\Models\IVTherapyBooking;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class IVTherapyRepository
{
    /**
     * Daftar IV booking aktif di cabang hari ini.
     */
    public function getActiveTodayByBranch(int $branchId): Collection
    {
        return IVTherapyBooking::with(['patient', 'chair', 'service'])
            ->where('branch_id', $branchId)
            ->where('booking_date', now()->toDateString())
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Riwayat IV booking pasien.
     */
    public function getPatientHistory(int $patientId, int $perPage = 10): LengthAwarePaginator
    {
        return IVTherapyBooking::with(['branch', 'service', 'chair'])
            ->where('patient_id', $patientId)
            ->orderByDesc('booking_date')
            ->paginate($perPage);
    }

    /**
     * Temukan booking IV berdasarkan ID dengan relasi lengkap.
     */
    public function findWithRelations(int $id): ?IVTherapyBooking
    {
        return IVTherapyBooking::with([
            'patient',
            'branch',
            'chair',
            'service',
            'bloodTest.results',
            'clearedByUser',
            'emr.diagnoses',
        ])->find($id);
    }
}
```

---

## `EMRRepository.php`

```php
<?php

namespace App\Repositories;

use App\Models\EMR;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EMRRepository
{
    /**
     * Riwayat kunjungan pasien (EMR finalized).
     */
    public function getPatientEMRs(int $patientId, int $perPage = 10): LengthAwarePaginator
    {
        return EMR::with(['doctor.user', 'branch', 'diagnoses'])
            ->where('patient_id', $patientId)
            ->where('is_finalized', true)
            ->orderByDesc('visit_date')
            ->paginate($perPage);
    }

    /**
     * Detail EMR lengkap.
     */
    public function findWithFullRelations(int $id): ?EMR
    {
        return EMR::with([
            'patient',
            'doctor.user',
            'branch',
            'booking.service',
            'ivBooking.service',
            'diagnoses',
            'prescriptions',
            'attachments',
        ])->find($id);
    }

    /**
     * EMR yang belum difinalisasi (untuk dokter).
     */
    public function getPendingEMRsByDoctor(int $doctorId, int $branchId): \Illuminate\Database\Eloquent\Collection
    {
        return EMR::with(['patient', 'booking', 'ivBooking'])
            ->where('doctor_id', $doctorId)
            ->where('branch_id', $branchId)
            ->where('is_finalized', false)
            ->orderByDesc('visit_date')
            ->get();
    }
}
```
