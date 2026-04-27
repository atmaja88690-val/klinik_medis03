# BSI Clinic — Service Classes (Business Logic)

> Semua service berada di `app/Services/`

---

## `SlotService.php`

```php
<?php

namespace App\Services;

use App\Models\DoctorSchedule;
use App\Models\Booking;
use App\Models\BookingLock;
use Carbon\Carbon;

class SlotService
{
    /**
     * Generate semua slot dari jadwal shift dokter.
     * Kembalikan array slot dengan status masing-masing.
     */
    public function getAvailableSlots(int $doctorId, int $branchId, string $date): array
    {
        $schedule = DoctorSchedule::where('doctor_id', $doctorId)
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('is_off', false)
            ->first();

        if (!$schedule) {
            return [];
        }

        $slots  = $this->generateSlots($schedule);
        $booked = $this->getBookedTimes($doctorId, $branchId, $date);
        $locked = $this->getLockedTimes($doctorId, $branchId, $date);

        return array_map(function ($slot) use ($booked, $locked, $schedule) {
            $start  = Carbon::parse($slot['start']);
            $end    = Carbon::parse($slot['end']);
            $status = $this->determineStatus($start, $end, $booked, $locked, $schedule);

            return array_merge($slot, ['status' => $status]);
        }, $slots);
    }

    /**
     * Generate slot berdasarkan parameter jadwal dokter.
     */
    private function generateSlots(DoctorSchedule $schedule): array
    {
        $slots    = [];
        $current  = Carbon::parse($schedule->date . ' ' . $schedule->start_time);
        $shiftEnd = Carbon::parse($schedule->date . ' ' . $schedule->end_time);
        $duration = $schedule->slot_duration_minutes;
        $buffer   = $schedule->buffer_minutes;

        while ($current->copy()->addMinutes($duration)->lte($shiftEnd)) {
            $slotEnd = $current->copy()->addMinutes($duration);

            // Skip jika overlap dengan jam istirahat
            if ($schedule->break_start && $schedule->break_end) {
                $breakStart = Carbon::parse($schedule->date . ' ' . $schedule->break_start);
                $breakEnd   = Carbon::parse($schedule->date . ' ' . $schedule->break_end);

                if ($current->lt($breakEnd) && $slotEnd->gt($breakStart)) {
                    $current = $breakEnd->copy();
                    continue;
                }
            }

            $slots[] = [
                'start'    => $current->format('H:i'),
                'end'      => $slotEnd->format('H:i'),
                'duration' => $duration,
            ];

            $current->addMinutes($duration + $buffer);
        }

        return $slots;
    }

    /**
     * Tentukan status slot: available | booked | locked | blocked.
     */
    private function determineStatus(
        Carbon $start,
        Carbon $end,
        array $booked,
        array $locked,
        DoctorSchedule $schedule
    ): string {
        $bufferSec = $schedule->buffer_minutes * 60;

        foreach ($booked as $b) {
            $bStart = Carbon::parse($b['start'])->subSeconds($bufferSec);
            $bEnd   = Carbon::parse($b['end'])->addSeconds($bufferSec);
            if ($start->lt($bEnd) && $end->gt($bStart)) {
                return 'booked';
            }
        }

        foreach ($locked as $l) {
            $lStart = Carbon::parse($l['start']);
            $lEnd   = Carbon::parse($l['end']);
            if ($start->lt($lEnd) && $end->gt($lStart)) {
                return 'locked';
            }
        }

        return 'available';
    }

    private function getBookedTimes(int $doctorId, int $branchId, string $date): array
    {
        return Booking::where('doctor_id', $doctorId)
            ->where('branch_id', $branchId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get(['start_time', 'end_time'])
            ->map(fn($b) => ['start' => $b->start_time, 'end' => $b->end_time])
            ->toArray();
    }

    private function getLockedTimes(int $doctorId, int $branchId, string $date): array
    {
        return BookingLock::where('service_type', 'booking')
            ->where('resource_id', $doctorId)
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('expires_at', '>', now())
            ->get(['start_time', 'end_time'])
            ->map(fn($l) => ['start' => $l->start_time, 'end' => $l->end_time])
            ->toArray();
    }

    /**
     * Cek apakah slot tertentu masih available.
     */
    public function isSlotAvailable(int $doctorId, int $branchId, string $date, string $startTime): bool
    {
        $slots = $this->getAvailableSlots($doctorId, $branchId, $date);

        foreach ($slots as $slot) {
            if ($slot['start'] === $startTime && $slot['status'] === 'available') {
                return true;
            }
        }

        return false;
    }
}
```

---

## `IVTherapyService.php`

```php
<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\IVTherapyBooking;
use App\Models\IVTherapyChair;
use App\Models\BookingLock;
use Carbon\Carbon;

class IVTherapyService
{
    /**
     * Cek apakah masih ada kursi IV yang tersedia di cabang pada timerange tertentu.
     * Lock duration = 1.5 jam untuk semua cabang.
     */
    public function checkAvailability(int $branchId, string $date, string $startTime): array
    {
        $branch       = Branch::findOrFail($branchId);
        $capacity     = $branch->iv_chair_count;
        $lockDuration = config('clinic.lock_duration.iv_therapy'); // 1.5
        $start        = Carbon::parse($date . ' ' . $startTime);
        $end          = $start->copy()->addHours($lockDuration);

        // Hitung booking aktif yang overlap dengan timerange
        $activeCount = IVTherapyBooking::where('branch_id', $branchId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show', 'completed'])
            ->where('start_time', '<', $end->format('H:i:s'))
            ->where('end_time', '>', $start->format('H:i:s'))
            ->count();

        // Tambah soft lock aktif
        $lockedCount = BookingLock::where('service_type', 'iv_therapy')
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('expires_at', '>', now())
            ->where('start_time', '<', $end->format('H:i:s'))
            ->where('end_time', '>', $start->format('H:i:s'))
            ->count();

        $used      = $activeCount + $lockedCount;
        $available = max(0, $capacity - $used);

        return [
            'branch_id'           => $branchId,
            'date'                => $date,
            'start_time'          => $startTime,
            'end_time'            => $end->format('H:i'),
            'capacity'            => $capacity,
            'used'                => $used,
            'available'           => $available,
            'is_available'        => $available > 0,
            'lock_duration_hours' => $lockDuration,
        ];
    }

    /**
     * Assign kursi IV ke booking baru.
     * Pilih kursi dengan nomor terkecil yang belum dipakai di timerange.
     */
    public function assignChair(int $branchId, string $date, string $startTime, string $endTime): ?int
    {
        $usedChairIds = IVTherapyBooking::where('branch_id', $branchId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->pluck('chair_id');

        $freeChair = IVTherapyChair::where('branch_id', $branchId)
            ->where('is_active', true)
            ->whereNotIn('id', $usedChairIds)
            ->orderBy('chair_number')
            ->first();

        return $freeChair?->id;
    }

    /**
     * Dapatkan status semua kursi di cabang untuk tanggal & waktu tertentu.
     */
    public function getChairStatuses(int $branchId, string $date, string $time): array
    {
        $chairs = IVTherapyChair::where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('chair_number')
            ->get();

        return $chairs->map(function ($chair) use ($date, $time) {
            $booking = IVTherapyBooking::where('chair_id', $chair->id)
                ->where('booking_date', $date)
                ->whereIn('status', ['confirmed', 'in_progress'])
                ->where('start_time', '<=', $time)
                ->where('end_time', '>', $time)
                ->first();

            $status = 'available';
            if ($booking) {
                $status = $booking->status === 'in_progress' ? 'in_progress' : 'booked';
            }

            return [
                'chair_id'     => $chair->id,
                'chair_number' => $chair->chair_number,
                'status'       => $status,
                'booking'      => $booking ? [
                    'booking_code' => $booking->booking_code,
                    'patient_name' => $booking->patient->name,
                    'start_time'   => $booking->start_time,
                    'end_time'     => $booking->end_time,
                ] : null,
            ];
        })->toArray();
    }
}
```

---

## `BookingService.php`

```php
<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Doctor;
use App\Models\Branch;
use App\Models\Service;
use App\Events\BookingCreated;
use App\Events\BookingCancelled;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private readonly SlotService           $slotService,
        private readonly LockService           $lockService,
        private readonly ConflictDetectionService $conflictService,
    ) {}

    /**
     * Buat booking baru setelah validasi lengkap.
     */
    public function createBooking(array $data, ?int $createdBy = null): Booking
    {
        $doctor  = Doctor::findOrFail($data['doctor_id']);
        $branch  = Branch::findOrFail($data['branch_id']);
        $service = Service::findOrFail($data['service_id']);

        // Validasi: dokter punya jadwal di cabang & tanggal ini
        if (!$this->slotService->isSlotAvailable(
            $data['doctor_id'],
            $data['branch_id'],
            $data['date'],
            $data['start_time']
        )) {
            throw ValidationException::withMessages([
                'start_time' => 'Slot waktu tidak tersedia atau sudah terisi.',
            ]);
        }

        // Validasi: tidak ada konflik jadwal pasien
        $this->conflictService->checkPatientConflict(
            $data['patient_id'],
            $data['date'],
            $data['start_time'],
            $data['service_id']
        );

        // Hitung end_time berdasarkan lock_duration layanan
        $start   = Carbon::parse($data['date'] . ' ' . $data['start_time']);
        $end     = $start->copy()->addHours($service->lock_duration_hours);

        // Cek jam operasional cabang
        $closeTime = Carbon::parse($data['date'] . ' ' . $branch->close_time);
        if ($end->gt($closeTime)) {
            throw ValidationException::withMessages([
                'start_time' => 'Booking melewati jam operasional cabang.',
            ]);
        }

        $booking = Booking::create([
            'booking_code'        => $this->generateBookingCode($branch->code, $data['date']),
            'patient_id'          => $data['patient_id'],
            'doctor_id'           => $data['doctor_id'],
            'branch_id'           => $data['branch_id'],
            'service_id'          => $data['service_id'],
            'booking_date'        => $data['date'],
            'start_time'          => $data['start_time'],
            'end_time'            => $end->format('H:i'),
            'lock_duration_hours' => $service->lock_duration_hours,
            'notes'               => $data['notes'] ?? null,
            'created_by'          => $createdBy,
            'status'              => 'pending',
        ]);

        // Hapus lock jika ada
        $this->lockService->releaseLock('booking', $data['doctor_id'], $data['branch_id'], $data['date'], $data['start_time']);

        event(new BookingCreated($booking));

        return $booking;
    }

    /**
     * Batalkan booking.
     */
    public function cancelBooking(Booking $booking, string $reason, ?int $cancelledBy = null): Booking
    {
        if (!$booking->canBeCancelled()) {
            throw ValidationException::withMessages([
                'booking' => 'Booking tidak dapat dibatalkan (minimal H-1 atau status tidak valid).',
            ]);
        }

        $booking->update([
            'status'       => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason'=> $reason,
        ]);

        event(new BookingCancelled($booking));

        return $booking;
    }

    /**
     * Generate kode booking: BSI-[CABANG]-[YYYYMMDD]-[4DIGIT]
     */
    private function generateBookingCode(string $branchCode, string $date): string
    {
        $dateStr = Carbon::parse($date)->format('Ymd');
        $prefix  = "BSI-{$branchCode}-{$dateStr}-";

        $last = Booking::where('booking_code', 'like', $prefix . '%')
            ->orderByDesc('booking_code')
            ->value('booking_code');

        $nextNumber = $last
            ? (int) substr($last, strlen($prefix)) + 1
            : 1;

        return $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
```

---

## `LockService.php`

```php
<?php

namespace App\Services;

use App\Models\BookingLock;
use Carbon\Carbon;

class LockService
{
    /**
     * Buat soft lock untuk slot tertentu.
     * TTL: 5 menit (dari config clinic.slot.soft_lock_ttl_seconds)
     */
    public function acquireLock(
        string $serviceType,
        int    $resourceId,
        int    $branchId,
        string $date,
        string $startTime,
        string $endTime,
        ?int   $patientId = null
    ): BookingLock {
        // Hapus lock lama yang sudah expire terlebih dahulu
        $this->cleanExpiredLocks();

        // Cek apakah sudah ada lock aktif pada slot ini
        $existing = BookingLock::where('service_type', $serviceType)
            ->where('resource_id', $resourceId)
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('start_time', $startTime)
            ->where('expires_at', '>', now())
            ->first();

        if ($existing) {
            throw new \RuntimeException('Slot ini sedang diproses oleh pengguna lain. Coba beberapa saat lagi.');
        }

        $ttl = config('clinic.slot.soft_lock_ttl_seconds', 300); // default 5 menit

        return BookingLock::create([
            'service_type' => $serviceType,
            'resource_id'  => $resourceId,
            'branch_id'    => $branchId,
            'date'         => $date,
            'start_time'   => $startTime,
            'end_time'     => $endTime,
            'patient_id'   => $patientId,
            'expires_at'   => Carbon::now()->addSeconds($ttl),
            'created_at'   => now(),
        ]);
    }

    /**
     * Batalkan lock berdasarkan ID.
     */
    public function releaseLockById(int $lockId): bool
    {
        return BookingLock::where('id', $lockId)->delete() > 0;
    }

    /**
     * Batalkan lock berdasarkan resource & slot.
     */
    public function releaseLock(
        string $serviceType,
        int    $resourceId,
        int    $branchId,
        string $date,
        string $startTime
    ): void {
        BookingLock::where('service_type', $serviceType)
            ->where('resource_id', $resourceId)
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('start_time', $startTime)
            ->delete();
    }

    /**
     * Hapus semua lock yang sudah kedaluwarsa.
     * Dipanggil oleh scheduler setiap menit.
     */
    public function cleanExpiredLocks(): int
    {
        return BookingLock::where('expires_at', '<=', now())->delete();
    }
}
```

---

## `ConflictDetectionService.php`

```php
<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\IVTherapyBooking;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ConflictDetectionService
{
    /**
     * Cek apakah pasien sudah punya booking yang overlap di waktu yang sama.
     */
    public function checkPatientConflict(
        int    $patientId,
        string $date,
        string $startTime,
        int    $serviceId
    ): void {
        $service      = Service::findOrFail($serviceId);
        $start        = Carbon::parse($date . ' ' . $startTime);
        $end          = $start->copy()->addHours($service->lock_duration_hours);
        $startStr     = $start->format('H:i:s');
        $endStr       = $end->format('H:i:s');

        // Cek conflict di bookings (appointment)
        $conflictBooking = Booking::where('patient_id', $patientId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('start_time', '<', $endStr)
            ->where('end_time', '>', $startStr)
            ->first();

        if ($conflictBooking) {
            throw ValidationException::withMessages([
                'start_time' => "Pasien sudah memiliki booking ({$conflictBooking->booking_code}) pada waktu yang bertabrakan.",
            ]);
        }

        // Cek conflict di iv_therapy_bookings
        $conflictIV = IVTherapyBooking::where('patient_id', $patientId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('start_time', '<', $endStr)
            ->where('end_time', '>', $startStr)
            ->first();

        if ($conflictIV) {
            throw ValidationException::withMessages([
                'start_time' => "Pasien sudah memiliki booking IV Therapy ({$conflictIV->booking_code}) pada waktu yang bertabrakan.",
            ]);
        }
    }
}
```

---

## `EMRService.php`

```php
<?php

namespace App\Services;

use App\Models\EMR;
use App\Models\EMRDiagnosis;
use App\Models\EMRPrescription;
use App\Models\AuditLog;
use App\Events\EMRUpdated;
use Illuminate\Validation\ValidationException;

class EMRService
{
    /**
     * Buat atau update EMR untuk kunjungan.
     */
    public function saveEMR(array $data, int $doctorId, int $branchId): EMR
    {
        $emr = EMR::updateOrCreate(
            [
                'booking_id'    => $data['booking_id'] ?? null,
                'iv_booking_id' => $data['iv_booking_id'] ?? null,
            ],
            array_merge($data, [
                'doctor_id' => $doctorId,
                'branch_id' => $branchId,
            ])
        );

        return $emr;
    }

    /**
     * Tambah diagnosis ke EMR.
     */
    public function addDiagnosis(EMR $emr, array $diagnosisData): EMRDiagnosis
    {
        if ($emr->is_finalized) {
            throw ValidationException::withMessages([
                'emr' => 'EMR sudah difinalisasi dan tidak dapat diubah.',
            ]);
        }

        return $emr->diagnoses()->create($diagnosisData);
    }

    /**
     * Tambah resep ke EMR.
     */
    public function addPrescription(EMR $emr, array $prescriptionData): EMRPrescription
    {
        if ($emr->is_finalized) {
            throw ValidationException::withMessages([
                'emr' => 'EMR sudah difinalisasi dan tidak dapat diubah.',
            ]);
        }

        return $emr->prescriptions()->create($prescriptionData);
    }

    /**
     * Finalisasi EMR (tidak bisa diedit lagi kecuali superadmin).
     */
    public function finalizeEMR(EMR $emr, int $finalizedBy): EMR
    {
        if ($emr->is_finalized) {
            throw ValidationException::withMessages([
                'emr' => 'EMR sudah difinalisasi sebelumnya.',
            ]);
        }

        $emr->update([
            'is_finalized' => true,
            'finalized_at' => now(),
        ]);

        AuditLog::create([
            'user_id'    => $finalizedBy,
            'action'     => 'finalized',
            'model_type' => EMR::class,
            'model_id'   => $emr->id,
            'new_values' => ['finalized_at' => now()->toISOString()],
        ]);

        event(new EMRUpdated($emr));

        return $emr;
    }
}
```

---

## `MedicalRecordNumberService.php`

```php
<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Patient;

class MedicalRecordNumberService
{
    /**
     * Generate no. rekam medis unik.
     * Format: BSI-[KODE CABANG]-[TAHUN]-[5 DIGIT URUT]
     * Contoh: BSI-JMB-2024-00001
     */
    public function generate(int $branchId): string
    {
        $branch = Branch::findOrFail($branchId);
        $year   = now()->year;
        $prefix = "BSI-{$branch->code}-{$year}-";

        $last = Patient::where('medical_record_no', 'like', $prefix . '%')
            ->orderByDesc('medical_record_no')
            ->value('medical_record_no');

        $nextNumber = $last
            ? (int) substr($last, strlen($prefix)) + 1
            : 1;

        return $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }
}
```

---

## `PatientService.php`

```php
<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Support\Facades\Hash;

class PatientService
{
    public function __construct(
        private readonly MedicalRecordNumberService $mrnService,
    ) {}

    /**
     * Registrasi pasien baru dari admin panel.
     * No. rekam medis di-generate otomatis.
     * Password di-generate dan dikembalikan (sekali tampil).
     */
    public function registerPatient(array $data): array
    {
        $mrn            = $this->mrnService->generate($data['branch_id']);
        $plainPassword  = $this->generatePassword();

        $patient = Patient::create([
            ...$data,
            'medical_record_no' => $mrn,
            'password'          => Hash::make($plainPassword),
        ]);

        return [
            'patient'        => $patient,
            'plain_password' => $plainPassword, // Tampilkan sekali ke admin
        ];
    }

    /**
     * Reset password pasien (admin only).
     */
    public function resetPassword(Patient $patient): string
    {
        $plain = $this->generatePassword();
        $patient->update(['password' => Hash::make($plain)]);

        return $plain;
    }

    private function generatePassword(int $length = 8): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyz23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        return substr(str_shuffle(str_repeat($chars, 5)), 0, $length);
    }
}
```

---

## `NotificationService.php`

```php
<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Patient;
use App\Models\Booking;
use App\Models\IVTherapyBooking;

class NotificationService
{
    /**
     * Kirim notifikasi booking berhasil.
     */
    public function notifyBookingCreated(Booking $booking): void
    {
        Notification::create([
            'patient_id' => $booking->patient_id,
            'title'      => 'Booking Berhasil',
            'body'       => "Booking Anda ({$booking->booking_code}) pada {$booking->booking_date->format('d M Y')} pukul {$booking->start_time} telah berhasil dibuat.",
            'type'       => 'booking_created',
            'data'       => ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code],
        ]);
    }

    /**
     * Kirim notifikasi reminder appointment H-1.
     */
    public function notifyBookingReminder(Booking $booking): void
    {
        Notification::create([
            'patient_id' => $booking->patient_id,
            'title'      => 'Reminder Appointment',
            'body'       => "Pengingat: Anda memiliki appointment besok ({$booking->booking_date->format('d M Y')}) pukul {$booking->start_time} di {$booking->branch->name}.",
            'type'       => 'booking_reminder',
            'data'       => ['booking_id' => $booking->id],
        ]);
    }

    /**
     * Kirim notifikasi booking dibatalkan.
     */
    public function notifyBookingCancelled(Booking $booking): void
    {
        Notification::create([
            'patient_id' => $booking->patient_id,
            'title'      => 'Booking Dibatalkan',
            'body'       => "Booking Anda ({$booking->booking_code}) telah dibatalkan. Alasan: {$booking->cancel_reason}",
            'type'       => 'booking_cancelled',
            'data'       => ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code],
        ]);
    }

    /**
     * Kirim notifikasi hasil blood test tersedia.
     */
    public function notifyBloodTestCompleted(int $patientId, int $bloodTestId): void
    {
        Notification::create([
            'patient_id' => $patientId,
            'title'      => 'Hasil Pemeriksaan Lab Tersedia',
            'body'       => 'Hasil pemeriksaan darah Anda sudah tersedia. Silakan cek di aplikasi.',
            'type'       => 'blood_test_completed',
            'data'       => ['blood_test_id' => $bloodTestId],
        ]);
    }

    /**
     * Kirim notifikasi IV clearance disetujui.
     */
    public function notifyIVClearanceApproved(IVTherapyBooking $ivBooking): void
    {
        Notification::create([
            'patient_id' => $ivBooking->patient_id,
            'title'      => 'IV Therapy Clearance Disetujui',
            'body'       => "Pre-screening Anda telah disetujui. Silakan datang ke {$ivBooking->branch->name} pada {$ivBooking->booking_date->format('d M Y')} pukul {$ivBooking->start_time}.",
            'type'       => 'iv_clearance_approved',
            'data'       => ['iv_booking_id' => $ivBooking->id],
        ]);
    }

    /**
     * Kirim notifikasi ke semua pasien yang punya appointment besok.
     * Dipanggil oleh scheduler setiap hari jam 08:00.
     */
    public function sendDailyReminders(): int
    {
        $tomorrow = now()->addDay()->format('Y-m-d');

        $bookings = \App\Models\Booking::with(['patient', 'branch'])
            ->where('booking_date', $tomorrow)
            ->whereIn('status', ['pending', 'confirmed'])
            ->get();

        foreach ($bookings as $booking) {
            $this->notifyBookingReminder($booking);
        }

        return $bookings->count();
    }
}
```

---

## `ReportService.php`

```php
<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\IVTherapyBooking;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Laporan booking dalam rentang tanggal.
     */
    public function bookingReport(array $filters): Collection
    {
        $query = Booking::with(['patient', 'doctor.user', 'branch', 'service'])
            ->whereBetween('booking_date', [$filters['date_from'], $filters['date_to']]);

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }

        if (!empty($filters['doctor_id'])) {
            $query->where('doctor_id', $filters['doctor_id']);
        }

        return $query->orderBy('booking_date')->get();
    }

    /**
     * Laporan occupancy kursi IV per cabang.
     */
    public function ivOccupancyReport(int $branchId, string $dateFrom, string $dateTo): array
    {
        $branch   = Branch::findOrFail($branchId);
        $capacity = $branch->iv_chair_count;

        $bookings = IVTherapyBooking::where('branch_id', $branchId)
            ->whereBetween('booking_date', [$dateFrom, $dateTo])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->selectRaw('booking_date, COUNT(*) as total_bookings, SUM(lock_duration_hours) as total_hours')
            ->groupBy('booking_date')
            ->orderBy('booking_date')
            ->get();

        return $bookings->map(function ($row) use ($capacity) {
            $operationalHours = 12; // Asumsi 12 jam operasional
            $maxCapacityHours = $capacity * $operationalHours;
            $occupancyRate    = $maxCapacityHours > 0
                ? round(($row->total_hours / $maxCapacityHours) * 100, 1)
                : 0;

            return [
                'date'            => $row->booking_date,
                'total_bookings'  => $row->total_bookings,
                'total_hours'     => $row->total_hours,
                'occupancy_rate'  => $occupancyRate,
            ];
        })->toArray();
    }

    /**
     * Summary no-show rate per periode.
     */
    public function noShowReport(int $branchId, string $dateFrom, string $dateTo): array
    {
        $total  = Booking::where('branch_id', $branchId)
            ->whereBetween('booking_date', [$dateFrom, $dateTo])
            ->whereNotIn('status', ['pending', 'cancelled'])
            ->count();

        $noShow = Booking::where('branch_id', $branchId)
            ->whereBetween('booking_date', [$dateFrom, $dateTo])
            ->where('status', 'no_show')
            ->count();

        return [
            'total'        => $total,
            'no_show'      => $noShow,
            'no_show_rate' => $total > 0 ? round(($noShow / $total) * 100, 1) : 0,
        ];
    }
}
```
