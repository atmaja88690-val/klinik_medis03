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
        private readonly SlotService $slotService,
        private readonly LockService $lockService,
        private readonly ConflictDetectionService $conflictService,
    ) {}

    public function createBooking(array $data, ?int $createdBy = null): Booking
    {
        $doctor = Doctor::findOrFail($data['doctor_id']);
        $branch = Branch::findOrFail($data['branch_id']);
        $service = Service::findOrFail($data['service_id']);
        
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

        $this->conflictService->checkPatientConflict(
            $data['patient_id'],
            $data['date'],
            $data['start_time'],
            $data['service_id']
        );

        $start = Carbon::parse($data['date'] . ' ' . $data['start_time']);
        $end = $start->copy()->addHours($service->lock_duration_hours);

        $closeTime = Carbon::parse($data['date'] . ' ' . $branch->close_time);
        if ($end->gt($closeTime)) {
            throw ValidationException::withMessages([
                'start_time' => 'Booking outside branch operating hours.',
            ]);
        }

        $booking = Booking::create([
            'booking_code' => $this->generateBookingCode($branch->code, $data['date']),
            'patient_id' => $data['patient_id'],
            'doctor_id' => $data['doctor_id'],
            'branch_id' => $data['branch_id'],
            'service_id' => $data['service_id'],
            'booking_date' => $data['date'],
            'start_time' => $data['start_time'],
            'end_time' => $end->format('H:i'),
            'lock_duration_hours' => $service->lock_duration_hours,
            'notes' => $data['notes'] ?? null,
            'created_by' => $createdBy,
            'status' => 'pending',
        ]);

        $this->lockService->releaseLock('booking', $data['doctor_id'], $data['branch_id'], $data['date'], $data['start_time']);

        event(new BookingCreated($booking));

        return $booking;
    }

    public function cancelBooking(Booking $booking, string $reason, ?int $cancelledBy = null): Booking
    {
        if (!$booking->canBeCancelled()) {
            throw ValidationException::withMessages([
                'booking' => 'Booking connot be cancelled (minimum H-1 or invalid status).',
            ]);
        }

        $booking->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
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
